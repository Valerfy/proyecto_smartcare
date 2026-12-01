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
                $_SESSION['detalle_error_cita'] = (string)($fila['d'] ?? '');
                error_log('sp_cancelar_cita: ' . ($fila['d'] ?? ''));
            }
            return in_array($resultado, ['ok', 'no_cancelable', 'expirada'], true) ? $resultado : 'error';
        } catch (PDOException $e) {
            error_log('Error cancelarPorPaciente: ' . $e->getMessage());
            return 'error';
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

    /** Motivo del último fallo de agendar(): código del procedimiento y, si hubo, el error SQL real. */
    public static $ultimoResultado = '';
    public static $ultimoDetalle   = '';

    public static function agendar($pacienteId, $medicoId, $fecha, $hora, $motivo, $recepcionistaId = null) {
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
            return $conexion->query("SELECT @resultado")->fetchColumn() === 'ok';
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

    /**
     * Una cita solo se puede atender el día en que ocurre (o después, si quedó sin atender),
     * y nunca si está cancelada. Devuelve null si se puede, o el código del motivo.
     */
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

        $cita = $conexion->prepare("SELECT paciente_id FROM cita WHERE id = :id");
        $cita->execute([':id' => $citaId]);
        $pacienteId = $cita->fetchColumn();
        if ($pacienteId === false) {
            return 'error';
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


    /** Citas futuras (pendientes o confirmadas) de un médico dentro de un rango de fechas. */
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

    /** Médicos que pueden tomar una cita: misma especialidad, activos, atienden ese día/hora y están libres. */
    public static function medicosReemplazo(int $citaId): array {
        $cita = self::findById($citaId);
        if (!$cita) return [];
        $origen = MedicoModel::findByUsuarioId($cita['medico_id']);
        $lista  = [];
        foreach (MedicoModel::listar() as $m) {
            $id = (int)$m['medico_id'];
            if ($id === (int)$cita['medico_id'])                                            continue;
            if ($origen && (int)$m['especialidad_id'] !== (int)$origen['especialidad_id'])  continue;
            if (isset($m['disponible']) && !(int)$m['disponible'])                          continue;
            if (!MedicoModel::atiendeEn($id, $cita['fecha'], $cita['hora']))                continue;
            if (!self::horarioDisponible($id, $cita['fecha'], $cita['hora']))               continue;
            $lista[] = $m;
        }
        return $lista;
    }

    /** Pasa UNA cita a otro médico (misma fecha y hora). Devuelve 'ok' o el motivo del rechazo. */
    public static function reasignar(int $citaId, int $nuevoMedicoId): string {
        $cita = self::findById($citaId);
        if (!$cita || !in_array($cita['estado'], ['pendiente', 'confirmada'], true)
            || $cita['fecha'] < date('Y-m-d'))                                              return 'no_valida';
        $nuevo = MedicoModel::findByUsuarioId($nuevoMedicoId);
        $viejo = MedicoModel::findByUsuarioId($cita['medico_id']);
        if (!$nuevo || !(int)$nuevo['estado'])                                              return 'no_valida';
        if ($viejo && (int)$nuevo['especialidad_id'] !== (int)$viejo['especialidad_id'])    return 'otra_especialidad';
        if (!MedicoModel::atiendeEn($nuevoMedicoId, $cita['fecha'], $cita['hora']))         return 'no_atiende';
        if (!self::horarioDisponible($nuevoMedicoId, $cita['fecha'], $cita['hora']))        return 'ocupado';

        $conexion = conexion::conectar();
        try {
            $conexion->beginTransaction();
            // Las canceladas siguen ocupando el índice único (médico, fecha, hora): hay que liberarlas
            self::liberarCancelados($conexion, $cita['paciente_id'], $nuevoMedicoId, $cita['fecha'], $cita['hora'], $citaId);
            $conexion->prepare("UPDATE cita SET medico_id = :n WHERE id = :id")
                     ->execute([':n' => $nuevoMedicoId, ':id' => $citaId]);
            $conexion->commit();
            return 'ok';
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            error_log('Error reasignar: ' . $e->getMessage());
            return 'ocupado';   // casi seguro: otro usuario tomó ese horario justo ahora
        }
    }
}
?>
