<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

class HistorialModel {

    public const SQL_MEDICAMENTOS =
        "(SELECT GROUP_CONCAT(md.nombre ORDER BY r.id SEPARATOR ', ')
          FROM receta r
          INNER JOIN medicamento md ON md.id = r.medicamento_id
          WHERE r.historial_id = h.id) AS medicamentos";

    public const SQL_PRESION =
        "CASE WHEN h.presion_sistolica IS NOT NULL AND h.presion_diastolica IS NOT NULL
              THEN CONCAT(h.presion_sistolica, '/', h.presion_diastolica) END AS presion_arterial";

    public static function historialPaciente($pacienteId) {
        $conexion = conexion::conectar();

        $sql = "SELECT h.diagnostico, h.observacion, h.receta_texto,
                       a.tipo_sangre, a.enfermedades, a.alergias,
                       " . self::SQL_MEDICAMENTOS . ",
                       " . self::SQL_PRESION . ",
                       h.peso, h.talla,
                       c.fecha, c.hora, ec.nombre AS estado, c.motivo,
                       CONCAT(um.nombre, ' ', um.apellido) AS medico,
                       COALESCE(e.nombre, 'Sin especialidad') AS especialidad
                FROM historial h
                INNER JOIN cita c         ON h.cita_id = c.id
                INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
                INNER JOIN usuario um     ON um.id = c.medico_id
                INNER JOIN medico m       ON m.usuario_id = c.medico_id
                LEFT JOIN especialidad e  ON m.especialidad_id = e.id
                LEFT JOIN vw_antecedentes_paciente a ON a.paciente_id = c.paciente_id
                WHERE c.paciente_id = :paciente_id
                ORDER BY c.fecha DESC, c.hora DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':paciente_id', $pacienteId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function historialMedico($medicoId, $buscar = '') {
        $conexion = conexion::conectar();

        $sql = "SELECT h.diagnostico, h.observacion, h.receta_texto,
                       a.tipo_sangre, a.enfermedades, a.alergias,
                       " . self::SQL_MEDICAMENTOS . ",
                       " . self::SQL_PRESION . ",
                       h.peso, h.talla,
                       c.fecha, c.hora, c.motivo,
                       u.nombre, u.apellido, u.ci
                FROM historial h
                INNER JOIN cita c         ON h.cita_id = c.id
                INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
                INNER JOIN usuario u      ON c.paciente_id = u.id
                LEFT JOIN vw_antecedentes_paciente a ON a.paciente_id = c.paciente_id
                WHERE c.medico_id = :medico_id
                  AND ec.nombre = 'completada'";

        if (!empty($buscar)) {
            $sql .= " AND (
                        u.nombre LIKE :buscar
                        OR u.apellido LIKE :buscar2
                        OR u.ci LIKE :buscar3
                      )";
        }

        $sql .= " ORDER BY c.fecha DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':medico_id', $medicoId);

        if (!empty($buscar)) {
            $like = "%$buscar%";
            $stmt->bindParam(':buscar', $like);
            $stmt->bindParam(':buscar2', $like);
            $stmt->bindParam(':buscar3', $like);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function separarPresion($texto): array {
        if (preg_match('/^\s*(\d{2,3})\s*\/\s*(\d{2,3})/', (string)$texto, $m)) {
            return [(int)$m[1], (int)$m[2]];
        }
        return [null, null];
    }

    private static function separarLista($texto, int $maxLargo): array {
        $items = [];
        foreach (preg_split('/[\r\n,;]+/', (string)$texto) as $parte) {
            $parte = trim($parte);
            if ($parte === '') continue;
            $items[mb_strtolower($parte, 'UTF-8')] = mb_substr($parte, 0, $maxLargo, 'UTF-8');
        }
        return array_values($items);
    }

    public static function guardarDiagnostico($citaId, $diagnostico, $observacion,
                                               $tipo_sangre, $enfermedades, $alergias,
                                               $medicamentos, $presion_arterial, $peso, $talla, $receta = '') {
        $conexion = conexion::conectar();
        try {
            $conexion->beginTransaction();

            $c = $conexion->prepare("SELECT paciente_id FROM cita WHERE id = :id");
            $c->execute([':id' => $citaId]);
            $pacienteId = $c->fetchColumn();
            if ($pacienteId === false) {
                $conexion->rollBack();
                return false;
            }

            [$sistolica, $diastolica] = self::separarPresion($presion_arterial);

            $datos = [
                ':diagnostico'        => $diagnostico,
                ':observacion'        => ($observacion !== '' ? $observacion : null),
                ':presion_sistolica'  => $sistolica,
                ':presion_diastolica' => $diastolica,
                ':peso'               => $peso,
                ':talla'              => $talla,
                ':receta_texto'       => ($receta !== '' ? $receta : null),
            ];

            $h = $conexion->prepare("SELECT id FROM historial WHERE cita_id = :cita_id");
            $h->execute([':cita_id' => $citaId]);
            $historialId = $h->fetchColumn();

            if ($historialId === false) {
                $ins = $conexion->prepare(
                    "INSERT INTO historial (cita_id, diagnostico, observacion, receta_texto, presion_sistolica, presion_diastolica, peso, talla)
                    VALUES (:cita_id, :diagnostico, :observacion, :receta_texto, :presion_sistolica, :presion_diastolica, :peso, :talla)"
                );
                $ins->execute($datos + [':cita_id' => $citaId]);
                $historialId = (int)$conexion->lastInsertId();
            } else {
                $upd = $conexion->prepare(
                    "UPDATE historial
                    SET diagnostico = :diagnostico, observacion = :observacion, receta_texto = :receta_texto,                         presion_sistolica = :presion_sistolica, presion_diastolica = :presion_diastolica,
                         peso = :peso, talla = :talla
                     WHERE id = :id"
                );
                $upd->execute($datos + [':id' => $historialId]);
                $conexion->prepare("DELETE FROM receta WHERE historial_id = :id")
                         ->execute([':id' => $historialId]);
            }

            $medIns = $conexion->prepare("INSERT IGNORE INTO medicamento (nombre) VALUES (:nombre)");
            $medSel = $conexion->prepare("SELECT id FROM medicamento WHERE nombre = :nombre");
            $rec    = $conexion->prepare("INSERT IGNORE INTO receta (historial_id, medicamento_id) VALUES (:historial_id, :medicamento_id)");
            foreach (self::separarLista($medicamentos, 150) as $med) {
                $medIns->execute([':nombre' => $med]);
                $medSel->execute([':nombre' => $med]);
                $rec->execute([':historial_id' => $historialId, ':medicamento_id' => (int)$medSel->fetchColumn()]);
            }

            if ($tipo_sangre !== '' && $tipo_sangre !== null) {
                $conexion->prepare("UPDATE paciente SET tipo_sangre_id = (SELECT id FROM tipo_sangre WHERE nombre = :ts) WHERE usuario_id = :id")
                         ->execute([':ts' => $tipo_sangre, ':id' => $pacienteId]);
            }

            $ant = $conexion->prepare(
                "INSERT IGNORE INTO antecedente (paciente_id, tipo_antecedente_id, descripcion)
                 VALUES (:paciente_id, (SELECT id FROM tipo_antecedente WHERE nombre = :tipo), :descripcion)"
            );
            foreach (self::separarLista($enfermedades, 200) as $d) {
                $ant->execute([':paciente_id' => $pacienteId, ':tipo' => 'enfermedad', ':descripcion' => $d]);
            }
            foreach (self::separarLista($alergias, 200) as $d) {
                $ant->execute([':paciente_id' => $pacienteId, ':tipo' => 'alergia', ':descripcion' => $d]);
            }

            $conexion->prepare(
                "UPDATE cita
                 SET estado_cita_id = (SELECT id FROM estado_cita WHERE nombre = 'completada')
                 WHERE id = :cita_id"
            )->execute([':cita_id' => $citaId]);

            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            error_log('Error guardarDiagnostico: ' . $e->getMessage());
            return false;
        }
    }
}
?>
