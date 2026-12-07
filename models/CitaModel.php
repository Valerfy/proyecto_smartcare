<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

class CitaModel {

    const VENTANA_CANCELACION = 180;

    const DIAS_MAX_ANTICIPACION = 30;

   
    public static function validarFecha(string $fecha): ?string {
        $dt = DateTime::createFromFormat('Y-m-d', $fecha);
        $errs = DateTime::getLastErrors();
        if (!$dt || ($errs && ($errs['warning_count'] > 0 || $errs['error_count'] > 0)) || $dt->format('Y-m-d') !== $fecha) {
            return 'La fecha no es válida.';
        }
        $hoy    = new DateTime('today');
        $limite = (clone $hoy)->modify('+' . self::DIAS_MAX_ANTICIPACION . ' days');
        $dt->setTime(0, 0);
        if ($dt < $hoy) {
            return 'No puedes agendar una cita en una fecha que ya pasó.';
        }
        if ($dt > $limite) {
            return 'Solo puedes agendar citas dentro de los próximos ' . self::DIAS_MAX_ANTICIPACION
                 . ' días (hasta el ' . $limite->format('d/m/Y') . ').';
        }
        if ((int)$dt->format('N') >= 6) {
            return 'No se atiende los fines de semana.';
        }
        return null;
    }

    public static function horaValida(string $hora): bool {
        return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
    }

    public static function citasHoyMedico($medicoId) {
        $conexion = conexion::conectar();
        $sql  = "SELECT c.*, ec.nombre AS estado, u.nombre, u.apellido, u.ci
                 FROM cita c
                 JOIN usuario u       ON c.paciente_id = u.id
                 JOIN estado_cita ec  ON ec.id = c.estado_cita_id
                 WHERE c.medico_id = :medico_id
                   AND c.fecha = CURDATE()
                   AND ec.nombre IN ('pendiente','confirmada')
                 ORDER BY c.hora ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':medico_id', $medicoId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function citasMedico($medicoId) {
        $conexion = conexion::conectar();
        $sql  = "SELECT c.*, ec.nombre AS estado, u.nombre, u.apellido, u.ci, h.diagnostico, h.observacion
                 FROM cita c
                 JOIN usuario u       ON c.paciente_id = u.id
                 JOIN estado_cita ec  ON ec.id = c.estado_cita_id
                 LEFT JOIN historial h ON h.cita_id = c.id
                 WHERE c.medico_id = :medico_id
                 ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':medico_id', $medicoId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function proximasPaciente($pacienteId, $limite = 3) {
        $conexion = conexion::conectar();
        $sql  = "SELECT fecha, hora, especialidad,
                        CONCAT('Dr(a). ', medico_nombre, ' ', medico_apellido) AS medico,
                        estado
                 FROM vw_citas_detalle
                 WHERE paciente_id = :paciente_id
                 ORDER BY fecha ASC, hora ASC
                 LIMIT :limite";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':paciente_id', $pacienteId);
        $stmt->bindParam(':limite',      $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function todasCitasPaciente($pacienteId) {
        $conexion = conexion::conectar();
        $sql  = "SELECT cita_id, fecha, hora, especialidad,
                        CONCAT('Dr(a). ', medico_nombre, ' ', medico_apellido) AS medico,
                        estado,
                        (fecha >= CURDATE()) AS es_proxima,
                        GREATEST(0, :ventana - TIMESTAMPDIFF(SECOND, creado_en, NOW())) AS segundos_restantes
                 FROM vw_citas_detalle
                 WHERE paciente_id = :paciente_id
                 ORDER BY fecha DESC, hora DESC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindValue(':ventana',     self::VENTANA_CANCELACION, PDO::PARAM_INT);
        $stmt->bindValue(':paciente_id', $pacienteId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public static function cancelarPorPaciente($citaId, $pacienteId) {
        $conexion = conexion::conectar();
        try {
            $stmt = $conexion->prepare("CALL sp_cancelar_cita(:cita, :paciente, :ventana, @resultado)");
            $stmt->bindValue(':cita',     (int)$citaId,     PDO::PARAM_INT);
            $stmt->bindValue(':paciente', (int)$pacienteId, PDO::PARAM_INT);
            $stmt->bindValue(':ventana',  self::VENTANA_CANCELACION, PDO::PARAM_INT);
            $stmt->execute();
            $stmt->closeCursor();

            $fila = $conexion->query("SELECT @resultado AS r, @cancelar_error AS d")->fetch(PDO::FETCH_ASSOC);
            $resultado = $fila['r'] ?? null;
            if ($resultado === 'error') {
                error_log('sp_cancelar_cita: ' . ($fila['d'] ?? ''));
            }
            if ($resultado === 'ok') {
                self::anularReasignacionesActivas((int)$citaId, 'Anulada automáticamente: el paciente canceló la cita');
            }
            return in_array($resultado, ['ok', 'no_cancelable', 'expirada'], true) ? $resultado : 'error';
        } catch (PDOException $e) {
            error_log('Error cancelarPorPaciente: ' . $e->getMessage());
            return 'error';
        }
    }

    /** Una cita cancelada o atendida no puede quedar con una solicitud de reasignación esperando respuesta. */
    public static function anularReasignacionesActivas(int $citaId, string $motivo): void {
        try {
            conexion::conectar()->prepare(
                "UPDATE reasignacion_cita SET estado='cancelada', activa=NULL, respondido_en=NOW(), justificacion=:j
                 WHERE cita_id=:c AND activa=1")
                ->execute([':j' => mb_substr($motivo, 0, 255), ':c' => $citaId]);
        } catch (Throwable $e) {
            error_log('anularReasignacionesActivas: ' . $e->getMessage());   // p. ej. migración de la Fase 2 sin aplicar
        }
    }

    public static function horarioDisponible($medicoId, $fecha, $hora) {
        $conexion = conexion::conectar();
        $sql  = "SELECT COUNT(*)
                 FROM cita c
                 JOIN estado_cita ec ON ec.id = c.estado_cita_id
                 WHERE c.medico_id = :medico_id
                   AND c.fecha = :fecha
                   AND c.hora  = :hora
                   AND ec.nombre <> 'cancelada'";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':medico_id', $medicoId);
        $stmt->bindParam(':fecha',     $fecha);
        $stmt->bindParam(':hora',      $hora);
        $stmt->execute();
        return $stmt->fetchColumn() == 0;
    }

    public static function pacienteDisponible($pacienteId, $fecha, $hora, $excluirCitaId = 0) {
        $conexion = conexion::conectar();
        $sql  = "SELECT COUNT(*)
                 FROM cita c
                 JOIN estado_cita ec ON ec.id = c.estado_cita_id
                 WHERE c.paciente_id = :paciente_id
                   AND c.fecha = :fecha
                   AND c.hora  = :hora
                   AND c.id   <> :excluir
                   AND ec.nombre <> 'cancelada'";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':paciente_id', $pacienteId);
        $stmt->bindParam(':fecha',       $fecha);
        $stmt->bindParam(':hora',        $hora);
        $stmt->bindParam(':excluir',     $excluirCitaId);
        $stmt->execute();
        return $stmt->fetchColumn() == 0;
    }

    public static function horariosOcupados(): array {
        $conexion = conexion::conectar();
        $sql  = "SELECT c.medico_id, c.fecha, c.hora
                 FROM cita c
                 JOIN estado_cita ec ON ec.id = c.estado_cita_id
                 WHERE c.fecha >= CURDATE() AND ec.nombre <> 'cancelada'";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        $ocupados = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $ocupados[(int)$f['medico_id']][] = $f['fecha'] . ' ' . substr($f['hora'], 0, 5);
        }
        return $ocupados;
    }

    private static function liberarCancelados(PDO $conexion, $pacienteId, $medicoId, $fecha, $hora, $excluirCitaId = 0): void {
        $s = $conexion->prepare(
            "SELECT c.id
             FROM cita c
             JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE ec.nombre = 'cancelada'
               AND c.id <> :excluir
               AND c.fecha = :fecha
               AND c.hora  = :hora
               AND (c.medico_id = :medico_id OR c.paciente_id = :paciente_id)"
        );
        $s->execute([
            ':excluir'     => $excluirCitaId,
            ':fecha'       => $fecha,
            ':hora'        => $hora,
            ':medico_id'   => $medicoId,
            ':paciente_id' => $pacienteId,
        ]);
        $del = $conexion->prepare("DELETE FROM cita WHERE id = :id");
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $idCancelada) {
            $del->execute([':id' => $idCancelada]);
        }
    }

    public static $ultimoResultado = '';
    public static $ultimoDetalle   = '';

    public static function agendar($pacienteId, $medicoId, $fecha, $hora, $motivo, $recepcionistaId = null) {
        // Sea cual sea la vía (paciente, recepción), un médico AUSENTE (ausencia aprobada) no recibe citas nuevas.
        require_once __DIR__ . '/SolicitudHorarioModel.php';
        if (SolicitudHorarioModel::enAusencia((int)$medicoId, (string)$fecha)) {
            self::$ultimoResultado = 'medico_ausente';
            self::$ultimoDetalle   = 'El médico está ausente en esa fecha.';
            return false;
        }
        require_once __DIR__ . '/MedicoModel.php';
        if (!MedicoModel::puedeRecibirCitas((int)$medicoId)) {
            self::$ultimoResultado = 'medico_invalido';
            self::$ultimoDetalle   = 'El médico está inactivo o no habilitado para nuevas citas.';
            return false;
        }
        $conexion = conexion::conectar();
        try {
            $stmt = $conexion->prepare(
                "CALL sp_agendar_cita(:paciente, :medico, :fecha, :hora, :motivo, :recepcionista, @cita_id, @resultado)"
            );
            $stmt->bindValue(':paciente',      (int)$pacienteId, PDO::PARAM_INT);
            $stmt->bindValue(':medico',        (int)$medicoId,   PDO::PARAM_INT);
            $stmt->bindValue(':fecha',         $fecha);
            $stmt->bindValue(':hora',          $hora);
            $stmt->bindValue(':motivo',        ($motivo !== null && $motivo !== '') ? $motivo : null);
            $stmt->bindValue(':recepcionista', $recepcionistaId !== null ? (int)$recepcionistaId : null,
                             $recepcionistaId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->execute();
            $stmt->closeCursor();

            $out = $conexion->query("SELECT @cita_id AS cita_id, @resultado AS resultado, @agendar_error AS detalle")->fetch(PDO::FETCH_ASSOC);
            if (($out['resultado'] ?? '') === 'ok' && (int)$out['cita_id'] > 0) {
                return (int)$out['cita_id'];
            }
            self::$ultimoResultado = (string)($out['resultado'] ?? 'sin_resultado');
            self::$ultimoDetalle   = (string)($out['detalle'] ?? '');
            error_log('sp_agendar_cita: ' . self::$ultimoResultado . ' ' . self::$ultimoDetalle);
            return false;
        } catch (PDOException $e) {
            self::$ultimoResultado = 'excepcion';
            self::$ultimoDetalle   = $e->getMessage();
            error_log('Error agendar cita: ' . $e->getMessage());
            return false;
        }
    }

    public static function cambiarEstado($citaId, $estado) {
        $conexion = conexion::conectar();
        try {
            $stmt = $conexion->prepare("CALL sp_cambiar_estado_cita(:id, :estado, @resultado)");
            $stmt->bindValue(':id',     (int)$citaId, PDO::PARAM_INT);
            $stmt->bindValue(':estado', (string)$estado);
            $stmt->execute();
            $stmt->closeCursor();
            $ok = $conexion->query("SELECT @resultado")->fetchColumn() === 'ok';
            if ($ok && in_array((string)$estado, ['cancelada', 'completada'], true)) {
                self::anularReasignacionesActivas((int)$citaId, 'Anulada automáticamente: la cita fue ' . ($estado === 'cancelada' ? 'cancelada' : 'atendida'));
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('Error cambiarEstado: ' . $e->getMessage());
            return false;
        }
    }

    public static function findById($citaId) {
        $conexion = conexion::conectar();
        $sql  = "SELECT c.*, ec.nombre AS estado, u.nombre, u.apellido
                 FROM cita c
                 JOIN usuario u      ON c.paciente_id = u.id
                 JOIN estado_cita ec ON ec.id = c.estado_cita_id
                 WHERE c.id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $citaId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function todas($buscar = '', $estado = '', $fecha = '') {
        $conexion = conexion::conectar();
        $sql  = "SELECT cita_id AS id, fecha, hora, estado, motivo,
                        CONCAT(paciente_nombre, ' ', paciente_apellido) AS paciente,
                        paciente_ci AS ci,
                        CONCAT('Dr(a). ', medico_nombre, ' ', medico_apellido) AS medico,
                        especialidad
                 FROM vw_citas_detalle
                 WHERE 1=1";

        if (!empty($buscar)) {
            $sql .= " AND (paciente_nombre LIKE :buscar OR paciente_apellido LIKE :buscar2 OR paciente_ci LIKE :buscar3)";
        }
        if (!empty($estado)) {
            $sql .= " AND estado = :estado";
        }
        if (!empty($fecha)) {
            $sql .= " AND fecha = :fecha";
        }

        $sql .= " ORDER BY fecha DESC, hora DESC";

        $stmt = $conexion->prepare($sql);

        if (!empty($buscar)) {
            $like = "%$buscar%";
            $stmt->bindParam(':buscar',  $like);
            $stmt->bindParam(':buscar2', $like);
            $stmt->bindParam(':buscar3', $like);
        }
        if (!empty($estado)) {
            $stmt->bindParam(':estado', $estado);
        }
        if (!empty($fecha)) {
            $stmt->bindParam(':fecha', $fecha);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function motivoNoAtendible(array $cita): ?string {
        if (($cita['estado'] ?? '') === 'cancelada')      return 'cancelada';
        if (($cita['fecha'] ?? '') > date('Y-m-d'))       return 'futura';
        return null;
    }

    public static function contadoresHoy($medicoId) {
        $conexion = conexion::conectar();

        $s1 = $conexion->prepare(
            "SELECT COUNT(*) FROM cita c
             JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE c.medico_id = :id AND c.fecha = CURDATE() AND ec.nombre <> 'cancelada'"
        );
        $s1->bindParam(':id', $medicoId);
        $s1->execute();

        $s2 = $conexion->prepare(
            "SELECT COUNT(*) FROM cita c
             JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE c.medico_id = :id AND c.fecha = CURDATE() AND ec.nombre = 'completada'"
        );
        $s2->bindParam(':id', $medicoId);
        $s2->execute();

        return [
            'total_programado'    => $s1->fetchColumn(),
            'pacientes_atendidos' => $s2->fetchColumn(),
        ];
    }

    public static function fichaCompleta($citaId) {
        $conexion = conexion::conectar();
        $sql  = "SELECT fecha, hora, motivo, estado,
                        paciente_nombre, paciente_apellido, paciente_ci AS ci,
                        medico_nombre, medico_apellido
                 FROM vw_citas_detalle
                 WHERE cita_id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $citaId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function citasPorFecha($fecha) {
        $conexion = conexion::conectar();
        $sql = "SELECT cita_id AS id, fecha, hora, estado, motivo,
                       paciente_nombre, paciente_apellido, paciente_ci AS ci,
                       medico_nombre, medico_apellido, especialidad
                FROM vw_citas_detalle
                WHERE fecha = :fecha
                ORDER BY hora ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function citasMesMedico($medicoId, $anio = null, $mes = null) {
        $conexion = conexion::conectar();
        $anio = $anio ?? date('Y');
        $mes  = $mes  ?? date('m');
        $sql  = "SELECT c.id, c.fecha, c.hora, ec.nombre AS estado, c.motivo,
                        u.nombre, u.apellido
                 FROM cita c
                 JOIN usuario u      ON c.paciente_id = u.id
                 JOIN estado_cita ec ON ec.id = c.estado_cita_id
                 WHERE c.medico_id = :medico_id
                   AND YEAR(c.fecha)  = :anio
                   AND MONTH(c.fecha) = :mes
                   AND ec.nombre <> 'cancelada'
                 ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':medico_id', $medicoId);
        $stmt->bindParam(':anio',      $anio, PDO::PARAM_INT);
        $stmt->bindParam(':mes',       $mes,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function editarCita($citaId, $medicoId, $fecha, $hora, $motivo) {
        $conexion = conexion::conectar();

        $cita = $conexion->prepare("SELECT c.paciente_id, c.medico_id, c.fecha, c.hora, ec.nombre AS estado
                                    FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id WHERE c.id = :id");
        $cita->execute([':id' => $citaId]);
        $actual = $cita->fetch(PDO::FETCH_ASSOC);
        if (!$actual) {
            return 'error';
        }
        $pacienteId = $actual['paciente_id'];
        // Una cita atendida o cancelada es un registro cerrado: no se mueve ni se reasigna.
        if (in_array($actual['estado'], ['completada', 'cancelada'], true)) {
            return 'cerrada';
        }
        // Si cambia médico, fecha u hora, el nuevo médico debe estar activo y atender en ese horario.
        $cambioAgenda = (int)$actual['medico_id'] !== (int)$medicoId || $actual['fecha'] !== $fecha
                        || substr((string)$actual['hora'], 0, 5) !== substr((string)$hora, 0, 5);
        if ($cambioAgenda) {
            require_once __DIR__ . '/MedicoModel.php';
            if (!MedicoModel::puedeRecibirCitas((int)$medicoId)) return 'medico_inactivo';
            require_once __DIR__ . '/SolicitudHorarioModel.php';
            if (SolicitudHorarioModel::enAusencia((int)$medicoId, (string)$fecha)) return 'ausente';
            if (!MedicoModel::atiendeEn((int)$medicoId, (string)$fecha, (string)$hora)) return 'fuera_horario';
        }

        $check = $conexion->prepare(
            "SELECT COUNT(*) FROM cita c
             JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE c.fecha = :fecha
               AND c.hora  = :hora
               AND c.id   <> :cita_id
               AND ec.nombre <> 'cancelada'
               AND (c.medico_id = :medico_id OR c.paciente_id = :paciente_id)"
        );
        $check->execute([
            ':fecha'       => $fecha,
            ':hora'        => $hora,
            ':cita_id'     => $citaId,
            ':medico_id'   => $medicoId,
            ':paciente_id' => $pacienteId,
        ]);
        if ($check->fetchColumn() > 0) {
            return 'ocupado';
        }

        require_once __DIR__ . '/SolicitudHorarioModel.php';
        if (SolicitudHorarioModel::enAusencia((int)$medicoId, (string)$fecha)) {
            return 'ausente';
        }

        try {
            $conexion->beginTransaction();
            self::liberarCancelados($conexion, $pacienteId, $medicoId, $fecha, $hora, $citaId);

            $sql  = "UPDATE cita
                     SET medico_id = :medico_id,
                         fecha     = :fecha,
                         hora      = :hora,
                         motivo    = :motivo
                     WHERE id = :id";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':medico_id' => $medicoId,
                ':fecha'     => $fecha,
                ':hora'      => $hora,
                ':motivo'    => ($motivo !== null && $motivo !== '') ? $motivo : null,
                ':id'        => $citaId,
            ]);
            $conexion->commit();
            return 'ok';
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            error_log('Error editarCita: ' . $e->getMessage());
            return 'error';
        }
    }


    public static function futurasDeMedico(int $medicoId, string $desde, string $hasta): array {
        $stmt = conexion::conectar()->prepare(
            "SELECT c.id, c.paciente_id, c.fecha, c.hora, c.motivo, ec.nombre AS estado, u.nombre, u.apellido
             FROM cita c
             JOIN estado_cita ec ON ec.id = c.estado_cita_id
             JOIN usuario u      ON u.id  = c.paciente_id
             WHERE c.medico_id = :m AND c.fecha BETWEEN :d AND :h AND c.fecha >= CURDATE()
               AND ec.nombre IN ('pendiente','confirmada')
             ORDER BY c.fecha, c.hora");
        $stmt->execute([':m' => $medicoId, ':d' => $desde, ':h' => $hasta]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
