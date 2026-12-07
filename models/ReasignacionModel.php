<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/MedicoModel.php';
require_once __DIR__ . '/CitaModel.php';
require_once __DIR__ . '/UsuarioModel.php';
require_once __DIR__ . '/NotificacionAdminModel.php';
require_once __DIR__ . '/SolicitudHorarioModel.php';
require_once __DIR__ . '/Validador.php';

/**
 * Reasignación de citas (Fase 2).
 *
 * Principio: la cita NUNCA cambia de médico hasta que el receptor ACEPTA. Cada intento es una fila en
 * `reasignacion_cita` (historial). Estados de la solicitud: pendiente_respuesta, aceptada, rechazada, cancelada.
 * Estados "de proceso" por cita (derivados, no se mezclan con el estado de la cita):
 *   pendiente_envio | pendiente_respuesta | aceptada | pendiente_nuevo_reemplazo
 */
class ReasignacionModel {

    public const MIN_JUSTIFICACION = 5;
    private const ACTIVAS = ['pendiente', 'confirmada'];

    private static bool $esquemaListo = false;

    public static function asegurarEsquema(): void {
        if (self::$esquemaListo) return;
        self::$esquemaListo = true;
        try {
            conexion::conectar()->exec(
                "CREATE TABLE IF NOT EXISTS reasignacion_cita (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    cita_id INT UNSIGNED NOT NULL,
                    ausencia_id INT UNSIGNED NULL,
                    medico_origen_id INT UNSIGNED NOT NULL,
                    medico_destino_id INT UNSIGNED NOT NULL,
                    estado ENUM('pendiente_respuesta','aceptada','rechazada','cancelada') NOT NULL DEFAULT 'pendiente_respuesta',
                    activa TINYINT NULL DEFAULT 1,
                    justificacion VARCHAR(255) NULL,
                    enviada_por INT UNSIGNED NULL,
                    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    respondido_en DATETIME NULL,
                    UNIQUE KEY uq_reasig_activa (cita_id, activa),
                    KEY idx_reasig_destino (medico_destino_id, estado),
                    KEY idx_reasig_ausencia (ausencia_id),
                    CONSTRAINT fk_reasig_cita FOREIGN KEY (cita_id) REFERENCES cita (id) ON DELETE CASCADE,
                    CONSTRAINT fk_reasig_origen FOREIGN KEY (medico_origen_id) REFERENCES usuario (id),
                    CONSTRAINT fk_reasig_destino FOREIGN KEY (medico_destino_id) REFERENCES usuario (id),
                    CONSTRAINT fk_reasig_ausencia FOREIGN KEY (ausencia_id) REFERENCES solicitud_horario (id) ON DELETE SET NULL
                 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $e) {
            error_log('reasignacion_cita: ' . $e->getMessage() . ' (ejecuta database/migracion_fase2_reasignacion.sql)');
        }
    }

    /* ---------- Reglas ---------- */

    public static function esReasignable(array $cita): bool {
<<<<<<< HEAD
        if (!in_array($cita['estado'] ?? '', self::ACTIVAS, true)) return false;
        $fecha = (string)($cita['fecha'] ?? '');
        if ($fecha > date('Y-m-d')) return true;
        // Una cita de hoy solo se reasigna si su hora todavía no pasó.
        return $fecha === date('Y-m-d') && substr((string)($cita['hora'] ?? '00:00'), 0, 5) > date('H:i');
=======
        return in_array($cita['estado'] ?? '', self::ACTIVAS, true) && ($cita['fecha'] ?? '') >= date('Y-m-d');
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
    }

    /** Solicitud pendiente de otro médico-cita para el mismo médico, fecha y hora (reserva blanda del horario). */
    private static function slotComprometido(int $destinoId, string $fecha, string $hora, int $excluirCitaId): bool {
        $st = conexion::conectar()->prepare(
            "SELECT COUNT(*) FROM reasignacion_cita r JOIN cita c ON c.id = r.cita_id
             WHERE r.medico_destino_id=:d AND r.activa=1 AND c.fecha=:f AND c.hora=:h AND c.id<>:x");
        $st->execute([':d'=>$destinoId, ':f'=>$fecha, ':h'=>$hora, ':x'=>$excluirCitaId]);
        return (int)$st->fetchColumn() > 0;
    }

    /** null si el médico puede recibir la cita; si no, el motivo. */
    private static function motivoNoElegible(?array $destino, ?array $origen, array $cita): ?string {
        if (!$destino || !(int)($destino['estado'] ?? 1))              return 'El médico de reemplazo no está activo.';
        if (isset($destino['disponible']) && !(int)$destino['disponible']) return 'El médico de reemplazo no está habilitado para nuevas citas.';
        if ((int)$destino['medico_id'] === (int)$cita['medico_id'])    return 'El reemplazo no puede ser el mismo médico.';
        if ($origen && (int)$destino['especialidad_id'] !== (int)$origen['especialidad_id'])
                                                                       return 'El reemplazo debe ser de la misma especialidad.';
        $h = substr((string)$cita['hora'], 0, 5);
        if (!MedicoModel::atiendeEn((int)$destino['medico_id'], $cita['fecha'], $h))
                                                                       return 'El médico de reemplazo no atiende en ese día u horario.';
        if (!CitaModel::horarioDisponible((int)$destino['medico_id'], $cita['fecha'], $cita['hora']))
                                                                       return 'El médico de reemplazo ya tiene una cita en ese horario.';
        if (self::slotComprometido((int)$destino['medico_id'], $cita['fecha'], $cita['hora'], (int)$cita['id']))
                                                                       return 'El médico de reemplazo ya tiene otra solicitud pendiente para ese horario.';
        return null;
    }

    /** Médicos que cumplen TODAS las condiciones para recibir esta cita. */
    public static function candidatos(int $citaId): array {
        self::asegurarEsquema();
        $cita = CitaModel::findById($citaId);
        if (!$cita || !self::esReasignable($cita)) return [];
        $origen = MedicoModel::findByUsuarioId((int)$cita['medico_id']);
        if (!$origen) return [];
        $lista = [];
        foreach (MedicoModel::listar() as $m) {
            if (self::motivoNoElegible($m, $origen, $cita) === null) $lista[] = $m;
        }
        return $lista;
    }

    /* ---------- Envío (administración) ---------- */

    /** @return array{0:bool,1:string} */
    public static function enviar(int $citaId, int $destinoId, int $adminId, ?int $ausenciaId = null): array {
        self::asegurarEsquema();
        if ($citaId <= 0 || $destinoId <= 0) return [false, 'Datos incompletos.'];
        $cn = conexion::conectar();
        try {
            $cn->beginTransaction();
            $st = $cn->prepare("SELECT c.*, ec.nombre AS estado FROM cita c
                                JOIN estado_cita ec ON ec.id=c.estado_cita_id WHERE c.id=:id FOR UPDATE");
            $st->execute([':id'=>$citaId]);
            $cita = $st->fetch(PDO::FETCH_ASSOC);
            if (!$cita) { $cn->rollBack(); return [false, 'La cita no existe.']; }
            if (!self::esReasignable($cita)) {
                $cn->rollBack();
                return [false, 'La cita ya no se puede reasignar (está atendida, cancelada o su fecha pasó).'];
            }
            if ($ausenciaId) {
                $s = $cn->prepare("SELECT * FROM solicitud_horario WHERE id=:id AND tipo='ausencia' AND estado='aprobada'");
                $s->execute([':id'=>$ausenciaId]);
                $aus = $s->fetch(PDO::FETCH_ASSOC);
                if (!$aus || (int)$aus['medico_id'] !== (int)$cita['medico_id']
                    || $cita['fecha'] < $aus['fecha_inicio'] || $cita['fecha'] > $aus['fecha_fin']) {
                    $cn->rollBack();
                    return [false, 'La cita no corresponde a esa ausencia aprobada.'];
                }
            }
            $a = $cn->prepare("SELECT COUNT(*) FROM reasignacion_cita WHERE cita_id=:c AND activa=1 FOR UPDATE");
            $a->execute([':c'=>$citaId]);
            if ((int)$a->fetchColumn() > 0) { $cn->rollBack(); return [false, 'Esa cita ya tiene una solicitud esperando respuesta.']; }

            $origen  = MedicoModel::findByUsuarioId((int)$cita['medico_id']);
            $destino = MedicoModel::findByUsuarioId($destinoId);
            if ($m = self::motivoNoElegible($destino, $origen, $cita)) { $cn->rollBack(); return [false, $m]; }

            $cn->prepare("INSERT INTO reasignacion_cita (cita_id, ausencia_id, medico_origen_id, medico_destino_id, enviada_por)
                          VALUES (:c,:a,:o,:d,:u)")
               ->execute([':c'=>$citaId, ':a'=>$ausenciaId ?: null, ':o'=>$cita['medico_id'], ':d'=>$destinoId, ':u'=>$adminId]);
            $cn->commit();
            return [true, 'Solicitud enviada.'];
        } catch (PDOException $e) {
            if ($cn->inTransaction()) $cn->rollBack();
            if ($e->getCode() === '23000') return [false, 'Esa cita ya tiene una solicitud esperando respuesta.'];
            error_log('ReasignacionModel::enviar: ' . $e->getMessage());
            return [false, 'No se pudo enviar la solicitud.'];
        }
    }

    /** Administración retira una solicitud que sigue sin respuesta (para elegir a otro médico). */
    public static function retirar(int $id, int $adminId): array {
        self::asegurarEsquema();
        $st = conexion::conectar()->prepare(
            "UPDATE reasignacion_cita SET estado='cancelada', activa=NULL, respondido_en=NOW(),
                    justificacion='Retirada por administración'
             WHERE id=:id AND estado='pendiente_respuesta'");
        $st->execute([':id'=>$id]);
        return $st->rowCount() > 0 ? [true, 'Solicitud retirada. Ya puedes elegir otro médico.']
                                   : [false, 'La solicitud ya fue respondida o no existe.'];
    }

    /* ---------- Respuesta (médico receptor) ---------- */

    /** @return array{0:bool,1:string} */
    public static function aceptar(int $id, int $medicoId): array {
        self::asegurarEsquema();
        $cn = conexion::conectar();
        $info = null;
        try {
            $cn->beginTransaction();
            $st = $cn->prepare("SELECT * FROM reasignacion_cita WHERE id=:id FOR UPDATE");
            $st->execute([':id'=>$id]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r || (int)$r['medico_destino_id'] !== $medicoId) { $cn->rollBack(); return [false, 'Esa solicitud no te corresponde.']; }
            if ($r['estado'] !== 'pendiente_respuesta')          { $cn->rollBack(); return [false, 'La solicitud ya fue respondida o retirada.']; }

            $st = $cn->prepare("SELECT c.*, ec.nombre AS estado FROM cita c
                                JOIN estado_cita ec ON ec.id=c.estado_cita_id WHERE c.id=:id FOR UPDATE");
            $st->execute([':id'=>$r['cita_id']]);
            $cita = $st->fetch(PDO::FETCH_ASSOC);

            if (!$cita || !self::esReasignable($cita) || (int)$cita['medico_id'] !== (int)$r['medico_origen_id']) {
                // La cita cambió desde que se envió: se anula la solicitud sin tocar nada más.
                $cn->prepare("UPDATE reasignacion_cita SET estado='cancelada', activa=NULL, respondido_en=NOW(),
                              justificacion='Anulada automáticamente: la cita cambió de estado, fecha o médico' WHERE id=:id")
                   ->execute([':id'=>$id]);
                $cn->commit();
                return [false, 'La cita ya no se puede reasignar (cambió de estado, fecha o médico). La solicitud se anuló.'];
            }
            $destino = MedicoModel::findByUsuarioId($medicoId);
            $origen  = MedicoModel::findByUsuarioId((int)$r['medico_origen_id']);
            // (slotComprometido ignora esta misma cita, así que su propia solicitud no cuenta como conflicto)
            if ($m = self::motivoNoElegible($destino, $origen, $cita)) {
                $cn->rollBack();
                return [false, 'No puedes aceptarla: ' . $m . ' Puedes rechazarla indicando el motivo.'];
            }

            // Un horario ocupado por una cita CANCELADA del receptor bloquea el índice único: se libera.
            $cn->prepare("DELETE c FROM cita c JOIN estado_cita ec ON ec.id=c.estado_cita_id
                          WHERE ec.nombre='cancelada' AND c.medico_id=:d AND c.fecha=:f AND c.hora=:h AND c.id<>:x")
               ->execute([':d'=>$medicoId, ':f'=>$cita['fecha'], ':h'=>$cita['hora'], ':x'=>$cita['id']]);

            // Cambio atómico de responsable: la misma fila de cita, sin duplicar nada.
            $u = $cn->prepare("UPDATE cita SET medico_id=:d WHERE id=:c AND medico_id=:o");
            $u->execute([':d'=>$medicoId, ':c'=>$cita['id'], ':o'=>$r['medico_origen_id']]);
            if ($u->rowCount() !== 1) { $cn->rollBack(); return [false, 'No se pudo actualizar la cita.']; }

            $cn->prepare("UPDATE reasignacion_cita SET estado='aceptada', activa=NULL, respondido_en=NOW() WHERE id=:id")
               ->execute([':id'=>$id]);
            $cn->commit();
            $info = ['cita'=>$cita, 'r'=>$r];
        } catch (PDOException $e) {
            if ($cn->inTransaction()) $cn->rollBack();
            if ($e->getCode() === '23000')
                return [false, 'Conflicto de horario: ya tienes otra cita en esa fecha y hora. Rechaza la solicitud indicando el motivo.'];
            error_log('ReasignacionModel::aceptar: ' . $e->getMessage());
            return [false, 'No se pudo aceptar la cita.'];
        }

        // Avisos posteriores al commit (un fallo aquí no revierte la reasignación)
        try {
            $c = $info['cita']; $r = $info['r'];
            $cuando = date('d/m/Y', strtotime($c['fecha'])) . ' a las ' . substr($c['hora'], 0, 5);
            $nd = UsuarioModel::findById($medicoId);  $no = UsuarioModel::findById((int)$r['medico_origen_id']);
            $pa = UsuarioModel::findById((int)$c['paciente_id']);
            $nomD = $nd ? 'Dr(a). ' . trim($nd['nombre'] . ' ' . $nd['apellido']) : 'el médico';
            NotificacionAdminModel::crear('Reasignación aceptada',
                "$nomD ACEPTÓ la cita de " . ($pa ? trim($pa['nombre'] . ' ' . $pa['apellido']) : 'un paciente')
                . " del $cuando" . ($no ? ' (antes con Dr(a). ' . trim($no['nombre'] . ' ' . $no['apellido']) . ').' : '.'),
                'exito', (int)$c['id']);
            UsuarioModel::crearNotificacion((int)$c['paciente_id'], 'Cita reasignada: confirmada',
                "Tu cita del $cuando será atendida por $nomD. La fecha y la hora no cambian.", 'exito', (int)$c['id']);
        } catch (Throwable $e) { error_log('avisos aceptar reasignación: ' . $e->getMessage()); }
        return [true, 'Cita aceptada. Ya aparece en tu calendario.'];
    }

    /** @return array{0:bool,1:string} */
    public static function rechazar(int $id, int $medicoId, string $justificacion): array {
        self::asegurarEsquema();
        $justificacion = mb_substr(trim(preg_replace('/\s+/u', ' ', $justificacion)), 0, 255);
        if (mb_strlen($justificacion) < self::MIN_JUSTIFICACION)
            return [false, 'Para rechazar debes escribir una justificación (mínimo ' . self::MIN_JUSTIFICACION . ' caracteres). La cita sigue pendiente de tu respuesta.'];
        if ($e = Validador::textoClinico($justificacion, 'Justificación', self::MIN_JUSTIFICACION, 255, true)) return [false, $e];

        $cn = conexion::conectar();
        try {
            $cn->beginTransaction();
            $st = $cn->prepare("SELECT * FROM reasignacion_cita WHERE id=:id FOR UPDATE");
            $st->execute([':id'=>$id]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r || (int)$r['medico_destino_id'] !== $medicoId) { $cn->rollBack(); return [false, 'Esa solicitud no te corresponde.']; }
            if ($r['estado'] !== 'pendiente_respuesta')          { $cn->rollBack(); return [false, 'La solicitud ya fue respondida o retirada.']; }
            // La cita NO se toca: sigue con su médico original, pendiente de un nuevo reemplazo.
            $cn->prepare("UPDATE reasignacion_cita SET estado='rechazada', activa=NULL, justificacion=:j, respondido_en=NOW() WHERE id=:id")
               ->execute([':j'=>$justificacion, ':id'=>$id]);
            $cn->commit();
        } catch (PDOException $e) {
            if ($cn->inTransaction()) $cn->rollBack();
            error_log('ReasignacionModel::rechazar: ' . $e->getMessage());
            return [false, 'No se pudo registrar el rechazo.'];
        }
        try {
            $c  = CitaModel::findById((int)$r['cita_id']);
            $nd = UsuarioModel::findById($medicoId);
            $pa = $c ? trim($c['nombre'] . ' ' . $c['apellido']) : 'un paciente';
            $cuando = $c ? date('d/m/Y', strtotime($c['fecha'])) . ' a las ' . substr($c['hora'], 0, 5) : '';
            NotificacionAdminModel::crear('Reasignación rechazada',
                'Dr(a). ' . ($nd ? trim($nd['nombre'] . ' ' . $nd['apellido']) : '') . " RECHAZÓ la cita de $pa del $cuando. "
                . "La cita sigue pendiente de reasignación. Justificación: «$justificacion»",
                'advertencia', (int)$r['cita_id']);
        } catch (Throwable $e) { error_log('aviso rechazo reasignación: ' . $e->getMessage()); }
        return [true, 'Cita rechazada. Administración recibió tu justificación y elegirá otro médico.'];
    }

    /* ---------- Consultas ---------- */

    private const SELECT_BASE =
        "SELECT r.id AS reasignacion_id, r.cita_id, r.ausencia_id, r.estado, r.justificacion, r.creado_en, r.respondido_en,
                r.medico_origen_id, r.medico_destino_id,
                c.fecha, c.hora, c.motivo,
                p.nombre AS pac_nombre, p.apellido AS pac_apellido, p.ci AS pac_ci,
                uo.nombre AS ori_nombre, uo.apellido AS ori_apellido,
                ud.nombre AS des_nombre, ud.apellido AS des_apellido,
                e.nombre AS especialidad
         FROM reasignacion_cita r
         JOIN cita c      ON c.id  = r.cita_id
         JOIN usuario p   ON p.id  = c.paciente_id
         JOIN usuario uo  ON uo.id = r.medico_origen_id
         JOIN usuario ud  ON ud.id = r.medico_destino_id
         JOIN medico mo   ON mo.usuario_id = r.medico_origen_id
         JOIN especialidad e ON e.id = mo.especialidad_id";

    public static function contarPendientes(int $medicoId): int {
        self::asegurarEsquema();
        try {
            $st = conexion::conectar()->prepare(
                "SELECT COUNT(*) FROM reasignacion_cita r JOIN cita c ON c.id=r.cita_id
                 JOIN estado_cita ec ON ec.id=c.estado_cita_id
                 WHERE r.medico_destino_id=:m AND r.estado='pendiente_respuesta' AND c.fecha>=CURDATE()
                   AND ec.nombre IN ('pendiente','confirmada')");
            $st->execute([':m'=>$medicoId]);
            return (int)$st->fetchColumn();
        } catch (Throwable $e) { return 0; }
    }

    public static function pendientesDeMedico(int $medicoId): array {
        self::asegurarEsquema();
        $st = conexion::conectar()->prepare(self::SELECT_BASE .
            " JOIN estado_cita ec ON ec.id = c.estado_cita_id
              WHERE r.medico_destino_id=:m AND r.estado='pendiente_respuesta' AND c.fecha>=CURDATE()
                AND ec.nombre IN ('pendiente','confirmada')
              ORDER BY c.fecha, c.hora");
        $st->execute([':m'=>$medicoId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function respondidasDeMedico(int $medicoId, int $limite = 15): array {
        self::asegurarEsquema();
        $st = conexion::conectar()->prepare(self::SELECT_BASE .
            " WHERE r.medico_destino_id=:m AND r.estado<>'pendiente_respuesta'
              ORDER BY r.respondido_en DESC, r.id DESC LIMIT :l");
        $st->bindValue(':m', $medicoId, PDO::PARAM_INT);
        $st->bindValue(':l', $limite, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** "Respuestas de los médicos": todos los intentos recientes. ultimo_intento=1 si es el más reciente de su cita. */
    public static function respuestasAdmin(int $limite = 40): array {
        self::asegurarEsquema();
        $st = conexion::conectar()->prepare(
            str_replace("FROM reasignacion_cita r", ", NOT EXISTS (SELECT 1 FROM reasignacion_cita r2 WHERE r2.cita_id=r.cita_id AND r2.id>r.id) AS ultimo_intento,
                (SELECT ci.medico_id FROM cita ci WHERE ci.id=r.cita_id) AS medico_actual
         FROM reasignacion_cita r", self::SELECT_BASE) .
            " ORDER BY r.id DESC LIMIT :l");
        $st->bindValue(':l', $limite, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

<<<<<<< HEAD
    /**
     * Avance de la reasignación por ausencia, para que el médico que se ausenta vea qué pasó con sus citas.
     * @param int[] $ausenciaIds
     * @return array<int,array{aceptadas:int,en_espera:int}>  ausencia_id => conteos
     */
    public static function resumenPorAusencias(array $ausenciaIds): array {
        $ids = array_values(array_filter(array_map('intval', $ausenciaIds)));
        if (!$ids) return [];
        self::asegurarEsquema();
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = conexion::conectar()->prepare(
            "SELECT ausencia_id, estado, COUNT(*) AS n FROM reasignacion_cita
             WHERE ausencia_id IN ($in) AND (estado='aceptada' OR (estado='pendiente_respuesta' AND activa=1))
             GROUP BY ausencia_id, estado");
        $st->execute($ids);
        $res = [];
        foreach ($ids as $i) $res[$i] = ['aceptadas' => 0, 'en_espera' => 0];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = $r['estado'] === 'aceptada' ? 'aceptadas' : 'en_espera';
            $res[(int)$r['ausencia_id']][$k] = (int)$r['n'];
        }
        return $res;
    }

=======
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
    public static function ausenciaPorId(int $id): ?array {
        $st = conexion::conectar()->prepare(
            "SELECT s.*, u.nombre, u.apellido, m.especialidad_id, e.nombre AS especialidad
             FROM solicitud_horario s
             JOIN usuario u ON u.id=s.medico_id
             JOIN medico m ON m.usuario_id=s.medico_id
             JOIN especialidad e ON e.id=m.especialidad_id
             WHERE s.id=:id AND s.tipo='ausencia' AND s.estado='aprobada'");
        $st->execute([':id'=>$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** Ausencias aprobadas vigentes, para el acceso directo desde administración. */
    public static function ausenciasVigentes(): array {
        $rows = conexion::conectar()->query(
            "SELECT s.id, s.medico_id, s.fecha_inicio, s.fecha_fin, u.nombre, u.apellido, e.nombre AS especialidad
             FROM solicitud_horario s JOIN usuario u ON u.id=s.medico_id
             JOIN medico m ON m.usuario_id=s.medico_id JOIN especialidad e ON e.id=m.especialidad_id
             WHERE s.tipo='ausencia' AND s.estado='aprobada' AND s.fecha_fin>=CURDATE()
             ORDER BY s.fecha_inicio")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$a) {
            $a['citas'] = count(SolicitudHorarioModel::citasAfectadas((int)$a['medico_id'], max($a['fecha_inicio'], date('Y-m-d')), $a['fecha_fin']));
        }
        return $rows;
    }

    /** Citas de una ausencia aprobada: las que conserva el médico + las ya enviadas/aceptadas por esa ausencia. */
    public static function citasDeAusencia(array $aus): array {
        self::asegurarEsquema();
        $st = conexion::conectar()->prepare(
            "SELECT c.id, c.fecha, c.hora, c.motivo, c.medico_id, c.paciente_id, ec.nombre AS estado,
                    u.nombre, u.apellido
             FROM cita c JOIN estado_cita ec ON ec.id=c.estado_cita_id JOIN usuario u ON u.id=c.paciente_id
             WHERE ((c.medico_id=:m AND c.fecha BETWEEN :d AND :h AND c.fecha>=CURDATE() AND ec.nombre IN ('pendiente','confirmada'))
                    OR c.id IN (SELECT cita_id FROM reasignacion_cita WHERE ausencia_id=:a))
             ORDER BY c.fecha, c.hora");
        $st->execute([':m'=>$aus['medico_id'], ':d'=>$aus['fecha_inicio'], ':h'=>$aus['fecha_fin'], ':a'=>$aus['id']]);
        return self::enriquecer($st->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Añade a cada cita su estado de proceso, último intento y candidatos reales. */
    public static function enriquecer(array $citas): array {
        if (!$citas) return [];
        $ids = array_map(fn($c) => (int)$c['id'], $citas);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = conexion::conectar()->prepare(
            "SELECT r.*, ud.nombre AS des_nombre, ud.apellido AS des_apellido FROM reasignacion_cita r
             JOIN usuario ud ON ud.id=r.medico_destino_id WHERE r.cita_id IN ($in) ORDER BY r.id");
        $st->execute($ids);
        $hist = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $hist[(int)$r['cita_id']][] = $r;

        foreach ($citas as &$c) {
            $h = $hist[(int)$c['id']] ?? [];
            $ult = $h ? end($h) : null;
            $c['intentos'] = count($h);
            $c['ultimo']   = $ult;
            $c['proceso']  = !$ult ? 'pendiente_envio' : match ($ult['estado']) {
                'pendiente_respuesta' => 'pendiente_respuesta',
                'aceptada'            => 'aceptada',
                'rechazada'           => 'pendiente_nuevo_reemplazo',
                default               => 'pendiente_envio',
            };
            $c['candidatos'] = in_array($c['proceso'], ['pendiente_envio', 'pendiente_nuevo_reemplazo'], true)
                ? self::candidatos((int)$c['id']) : [];
        }
        unset($c);
        return $citas;
    }
}
