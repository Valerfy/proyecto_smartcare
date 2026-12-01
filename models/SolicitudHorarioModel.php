<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/Validador.php';
require_once __DIR__ . '/MedicoModel.php';
require_once __DIR__ . '/UsuarioModel.php';

class SolicitudHorarioModel {
    public const MIN_DIAS_CAMBIO   = 7;
    public const MIN_DIAS_AUSENCIA = 3;
    public const MAX_DIAS_AUSENCIA = 15;
    public const MAX_CAMBIOS_MES   = 2;
    public const CATEGORIAS = [
        'capacitacion'  => 'Capacitación / congreso',
        'institucional' => 'Actividad institucional',
        'salud'         => 'Motivo de salud (no detalles diagnósticos)',
        'personal'      => 'Motivo personal',
        'otro'          => 'Otro (explicar)',
    ];
    private const ACTIVAS = "('pendiente','confirmada')";   // estados de cita que cuentan

    private static function fecha(string $v): ?string {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    /** null = creada; texto = error para mostrar al médico. */
    public static function crear(int $medicoId, array $d): ?string {
        $tipo = (string)($d['tipo'] ?? '');
        if (!in_array($tipo, ['cambio_horario','ausencia'], true)) return 'Tipo de solicitud inválido.';
        $cat = (string)($d['categoria'] ?? '');
        if (!isset(self::CATEGORIAS[$cat])) return 'Elige el motivo.';

        $urgente = $tipo === 'ausencia' && !empty($d['urgente']);
        $detalle = trim((string)($d['detalle'] ?? ''));
        if ($e = Validador::textoClinico($detalle, 'Detalle', 10, 255, $urgente || $cat === 'otro')) return $e;

        $ini = self::fecha((string)($d['fecha_inicio'] ?? ''));
        $fin = $tipo === 'ausencia' ? self::fecha((string)($d['fecha_fin'] ?? '')) : $ini;
        if (!$ini || !$fin)        return 'Fecha inválida.';
        if ($fin < $ini)           return 'La fecha final no puede ser anterior a la inicial.';
        if ($ini < date('Y-m-d'))  return 'La fecha no puede ser pasada.';

        $anticipacion = (int)((strtotime($ini) - strtotime(date('Y-m-d'))) / 86400);
        $minimo = $tipo === 'ausencia' ? self::MIN_DIAS_AUSENCIA : self::MIN_DIAS_CAMBIO;
        if (!$urgente && $anticipacion < $minimo)
            return "Avisa con al menos $minimo días de anticipación" . ($tipo === 'ausencia' ? ' (o márcala como urgente).' : '.');
        if ($tipo === 'ausencia' && ((strtotime($fin) - strtotime($ini)) / 86400) + 1 > self::MAX_DIAS_AUSENCIA)
            return 'Una ausencia mayor a ' . self::MAX_DIAS_AUSENCIA . ' días debe tratarse directamente con administración.';

        $dia = $hi = $hf = null;
        if ($tipo === 'cambio_horario') {
            $dia = (int)($d['dia_semana'] ?? 0);
            $hi  = (string)($d['hora_inicio'] ?? '');
            $hf  = (string)($d['hora_fin'] ?? '');
            if ($e = MedicoModel::validarBloque($dia, $hi, $hf)) return $e;
        }

        $cn = conexion::conectar();
        if ($tipo === 'cambio_horario') {          // límite de frecuencia
            $st = $cn->prepare("SELECT COUNT(*) FROM solicitud_horario
                                WHERE medico_id=:m AND tipo='cambio_horario'
                                  AND estado IN ('pendiente','aprobada') AND creado_en >= (NOW() - INTERVAL 30 DAY)");
            $st->execute([':m'=>$medicoId]);
            if ((int)$st->fetchColumn() >= self::MAX_CAMBIOS_MES)
                return 'Ya pediste ' . self::MAX_CAMBIOS_MES . ' cambios de horario en los últimos 30 días. Consulta con administración.';
        }
        $st = $cn->prepare("SELECT COUNT(*) FROM solicitud_horario          -- evita duplicadas
                            WHERE medico_id=:m AND tipo=:t AND estado='pendiente'
                              AND fecha_inicio <= :fin AND fecha_fin >= :ini");
        $st->execute([':m'=>$medicoId, ':t'=>$tipo, ':ini'=>$ini, ':fin'=>$fin]);
        if ((int)$st->fetchColumn() > 0) return 'Ya tienes una solicitud pendiente para esas fechas.';

        $cn->prepare("INSERT INTO solicitud_horario
              (medico_id, tipo, fecha_inicio, fecha_fin, dia_semana, hora_inicio, hora_fin, categoria, detalle, urgente)
              VALUES (:m,:t,:i,:f,:d,:hi,:hf,:c,:de,:u)")
           ->execute([':m'=>$medicoId, ':t'=>$tipo, ':i'=>$ini, ':f'=>$fin, ':d'=>$dia, ':hi'=>$hi, ':hf'=>$hf,
                      ':c'=>$cat, ':de'=>$detalle !== '' ? $detalle : null, ':u'=>$urgente ? 1 : 0]);
        return null;
    }

    public static function cancelar(int $id, int $medicoId): bool {
        $st = conexion::conectar()->prepare("UPDATE solicitud_horario SET estado='cancelada'
                                             WHERE id=:id AND medico_id=:m AND estado='pendiente'");
        $st->execute([':id'=>$id, ':m'=>$medicoId]);
        return $st->rowCount() > 0;
    }

    public static function delMedico(int $medicoId): array {
        $st = conexion::conectar()->prepare("SELECT * FROM solicitud_horario WHERE medico_id=:m ORDER BY creado_en DESC LIMIT 30");
        $st->execute([':m'=>$medicoId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function contarPendientes(): int {
        return (int)conexion::conectar()->query("SELECT COUNT(*) FROM solicitud_horario WHERE estado='pendiente'")->fetchColumn();
    }

    /** Para la bandeja del revisor: pendientes primero, urgentes arriba. */
    public static function paraRevision(): array {
        return conexion::conectar()->query(
            "SELECT s.*, CONCAT(u.nombre,' ',u.apellido) AS medico
             FROM solicitud_horario s JOIN usuario u ON u.id = s.medico_id
             ORDER BY s.estado='pendiente' DESC, s.urgente DESC, s.creado_en DESC LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Citas activas dentro de una ausencia. con_tratamiento = prioridad para reubicar. */
    public static function citasAfectadas(int $medicoId, string $desde, string $hasta): array {
        $st = conexion::conectar()->prepare(
            "SELECT c.id, c.paciente_id, c.fecha, c.hora,
                    EXISTS (SELECT 1 FROM tratamiento t WHERE t.paciente_id=c.paciente_id
                            AND t.medico_id=c.medico_id AND t.estado='activo') AS con_tratamiento
             FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE c.medico_id=:m AND c.fecha BETWEEN :d AND :h AND ec.nombre IN " . self::ACTIVAS . "
             ORDER BY c.fecha, c.hora");
        $st->execute([':m'=>$medicoId, ':d'=>$desde, ':h'=>$hasta]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** ¿El médico tiene una ausencia aprobada ese día? (la usa atiendeEn) */
    public static function enAusencia(int $medicoId, string $fecha): bool {
        $st = conexion::conectar()->prepare("SELECT 1 FROM solicitud_horario
             WHERE medico_id=:m AND tipo='ausencia' AND estado='aprobada' AND :f BETWEEN fecha_inicio AND fecha_fin LIMIT 1");
        $st->execute([':m'=>$medicoId, ':f'=>$fecha]);
        return (bool)$st->fetchColumn();
    }

    /** Aprueba o rechaza. null = ok; texto = error para el revisor. */
    public static function resolver(int $id, int $revisorId, bool $aprobar, string $respuesta): ?string {
        $respuesta = trim($respuesta);
        if (!$aprobar && mb_strlen($respuesta) < 5) return 'Indica el motivo del rechazo (mínimo 5 caracteres).';
        if ($respuesta !== '' && ($e = Validador::textoClinico($respuesta, 'Respuesta', 5, 255))) return $e;

        $cn = conexion::conectar();
        $cn->beginTransaction();
        try {
            $st = $cn->prepare("SELECT * FROM solicitud_horario WHERE id=:id AND estado='pendiente' FOR UPDATE");
            $st->execute([':id'=>$id]);
            $s = $st->fetch(PDO::FETCH_ASSOC);
            if (!$s) { $cn->rollBack(); return 'La solicitud ya fue resuelta o no existe.'; }
            $medicoId = (int)$s['medico_id'];

            if ($aprobar && $s['tipo'] === 'cambio_horario') {
                // Todas las citas futuras activas de ese día de la semana deben caber en el nuevo bloque
                $st = $cn->prepare("SELECT COUNT(*) FROM cita c JOIN estado_cita ec ON ec.id=c.estado_cita_id
                    WHERE c.medico_id=:m AND c.fecha >= CURDATE() AND WEEKDAY(c.fecha)+1 = :d
                      AND (c.hora < :hi OR c.hora >= :hf) AND ec.nombre IN " . self::ACTIVAS);
                $st->execute([':m'=>$medicoId, ':d'=>$s['dia_semana'], ':hi'=>$s['hora_inicio'], ':hf'=>$s['hora_fin']]);
                $n = (int)$st->fetchColumn();
                if ($n > 0) { $cn->rollBack(); return "Hay $n cita(s) futuras fuera del nuevo horario. Reasígnalas o reprográmalas primero."; }

                $cn->prepare("DELETE FROM horario_medico WHERE medico_id=:m AND dia_semana=:d")
                   ->execute([':m'=>$medicoId, ':d'=>$s['dia_semana']]);
                $cn->prepare("INSERT INTO horario_medico (medico_id, dia_semana, hora_inicio, hora_fin) VALUES (:m,:d,:hi,:hf)")
                   ->execute([':m'=>$medicoId, ':d'=>$s['dia_semana'], ':hi'=>$s['hora_inicio'], ':hf'=>$s['hora_fin']]);
            }

            $cn->prepare("UPDATE solicitud_horario SET estado=:e, respuesta=:r, revisado_por=:u, revisado_en=NOW() WHERE id=:id")
               ->execute([':e'=>$aprobar ? 'aprobada' : 'rechazada', ':r'=>$respuesta !== '' ? $respuesta : null,
                          ':u'=>$revisorId, ':id'=>$id]);
            $cn->commit();
        } catch (Throwable $e) {
            if ($cn->inTransaction()) $cn->rollBack();
            error_log('resolver solicitud: ' . $e->getMessage());
            return 'No se pudo procesar la solicitud.';
        }
        
        if ($aprobar && $s['tipo'] === 'ausencia') {
            foreach (self::citasAfectadas($medicoId, $s['fecha_inicio'], $s['fecha_fin']) as $c) {
                UsuarioModel::crearNotificacion(
                    (int)$c['paciente_id'],
                    'Tu cita necesita reprogramarse',
                    'Tu cita del ' . date('d/m/Y', strtotime($c['fecha'])) . ' a las ' . substr($c['hora'], 0, 5) .
                    ' no podrá realizarse. Recepción te contactará para reprogramarla.',
                    'advertencia',
                    (int)$c['id']
                    );
                    }
    // 2. Avisar a todos los recepcionistas
    $nombreMedico = $s['medico'] ?? 'Un médico';
    $mensajeRecepcion = "$nombreMedico estará ausente del " .
        date('d/m/Y', strtotime($s['fecha_inicio'])) . " al " .
        date('d/m/Y', strtotime($s['fecha_fin'])) .
        ". Hay que reprogramar o reasignar las citas de esos días.";

    $cn = conexion::conectar();
    $recepcionistas = $cn->query(
        "SELECT u.id FROM usuario u
         JOIN rol r ON r.id = u.rol_id
         WHERE r.nombre = 'recepcionista' AND u.estado = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($recepcionistas as $rid) {
        UsuarioModel::crearNotificacion(
            (int)$rid,
            'Ausencia de médico aprobada',
            $mensajeRecepcion,
            'advertencia'
        );
    }
}
        return null;
    }
}