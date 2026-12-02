<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/HistorialModel.php';

class ReporteModel {

    public const TIPOS_SANGRE = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    private const DONANTES = [
        'A+'  => ['A+', 'A-', 'O+', 'O-'],
        'A-'  => ['A-', 'O-'],
        'B+'  => ['B+', 'B-', 'O+', 'O-'],
        'B-'  => ['B-', 'O-'],
        'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-'],
        'AB-' => ['AB-', 'A-', 'B-', 'O-'],
        'O+'  => ['O+', 'O-'],
        'O-'  => ['O-'],
    ];

    public static function tipoValido($valor): string {
        $t = str_replace(' ', '+', strtoupper(trim((string)$valor)));
        return in_array($t, self::TIPOS_SANGRE, true) ? $t : '';
    }

    public static function donantesPara(string $tipo): array {
        return self::DONANTES[$tipo] ?? [];
    }

    private static function filtros(string $colFecha, string $desde, string $hasta, array $tiposSangre, string $colSangre, array &$p): string {
        $w = '';
        if ($desde !== '') { $w .= " AND $colFecha >= :fd"; $p[':fd'] = $desde; }
        if ($hasta !== '') { $w .= " AND $colFecha <= :fh"; $p[':fh'] = $hasta; }
        if ($tiposSangre) {
            $ph = [];
            foreach (array_values($tiposSangre) as $i => $t) {
                $ph[] = ":ts$i";
                $p[":ts$i"] = $t;
            }
            $w .= " AND $colSangre IN (" . implode(',', $ph) . ")";
        }
        return $w;
    }

    public static function historialParaReporte($medicoId, $fechaDesde = '', $fechaHasta = '', $pacienteId = null, array $tiposSangre = []) {
        $p = [':medico_id' => $medicoId];
        $w = self::filtros('c.fecha', (string)$fechaDesde, (string)$fechaHasta, $tiposSangre, 'a.tipo_sangre', $p);
        if (!empty($pacienteId)) {
            $w .= " AND c.paciente_id = :paciente_id";
            $p[':paciente_id'] = $pacienteId;
        }

        $sql = "SELECT h.diagnostico, h.observacion, h.receta_texto,
                       a.tipo_sangre, a.enfermedades, a.alergias,
                       " . HistorialModel::SQL_MEDICAMENTOS . ",
                       " . HistorialModel::SQL_PRESION . ",
                       h.peso, h.talla,
                       c.fecha, c.hora, c.motivo,
                       u.nombre, u.apellido, u.ci, u.fecha_nac,
                       COALESCE(e.nombre, 'Sin especialidad') AS especialidad
                FROM historial h
                INNER JOIN cita c         ON h.cita_id = c.id
                INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
                INNER JOIN usuario u      ON c.paciente_id = u.id
                INNER JOIN medico m       ON c.medico_id = m.usuario_id
                LEFT JOIN especialidad e  ON m.especialidad_id = e.id
                LEFT JOIN vw_antecedentes_paciente a ON a.paciente_id = c.paciente_id
                WHERE c.medico_id = :medico_id
                  AND ec.nombre = 'completada'
                  $w
                ORDER BY c.fecha DESC, c.hora DESC";

        $stmt = conexion::conectar()->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function estadisticasMedico($medicoId, $fechaDesde = '', $fechaHasta = '', array $tiposSangre = []) {
        $conexion = conexion::conectar();
        $p = [':medico_id' => $medicoId];
        $w = self::filtros('c.fecha', (string)$fechaDesde, (string)$fechaHasta, $tiposSangre, 'ts.nombre', $p);

        $joins = "INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
                  LEFT JOIN paciente pa ON pa.usuario_id = c.paciente_id
                  LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id";

        $stmt = $conexion->prepare(
            "SELECT ec.nombre AS estado, COUNT(*) AS total
             FROM cita c $joins
             WHERE c.medico_id = :medico_id $w
             GROUP BY ec.nombre"
        );
        $stmt->execute($p);
        $citasPorEstado = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt2 = $conexion->prepare(
            "SELECT COUNT(DISTINCT c.paciente_id)
             FROM cita c $joins
             WHERE c.medico_id = :medico_id $w AND ec.nombre = 'completada'"
        );
        $stmt2->execute($p);

        return [
            'citas_por_estado' => $citasPorEstado,
            'pacientes_unicos' => $stmt2->fetchColumn(),
        ];
    }

    public static function tratamientosResumen($medicoId, $fechaDesde = '', $fechaHasta = '', array $tiposSangre = []): array {
        $res = ['activo' => 0, 'completado' => 0, 'suspendido' => 0, 'vencidos' => 0];
        try {
            $p = [':medico_id' => $medicoId];
            $w = self::filtros('t.fecha_inicio', (string)$fechaDesde, (string)$fechaHasta, $tiposSangre, 'ts.nombre', $p);
            $stmt = conexion::conectar()->prepare(
                "SELECT t.estado, COUNT(*) AS total,
                        SUM(t.estado = 'activo' AND t.proximo_control IS NOT NULL AND t.proximo_control < CURDATE()) AS vencidos
                 FROM tratamiento t
                 LEFT JOIN paciente pa ON pa.usuario_id = t.paciente_id
                 LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
                 WHERE t.medico_id = :medico_id $w
                 GROUP BY t.estado"
            );
            $stmt->execute($p);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
                if (isset($res[$f['estado']])) $res[$f['estado']] = (int)$f['total'];
                $res['vencidos'] += (int)$f['vencidos'];
            }
        } catch (Throwable $e) {
            error_log('tratamientosResumen: ' . $e->getMessage());
        }
        return $res;
    }

    public static function citasPorDiaSemana($medicoId, $fechaDesde = '', $fechaHasta = '', array $tiposSangre = []): array {
        $dias = array_fill(0, 7, 0);
        $p = [':medico_id' => $medicoId];
        $w = self::filtros('c.fecha', (string)$fechaDesde, (string)$fechaHasta, $tiposSangre, 'ts.nombre', $p);
        $stmt = conexion::conectar()->prepare(
            "SELECT WEEKDAY(c.fecha) AS dia, COUNT(*) AS total
             FROM cita c
             INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             LEFT JOIN paciente pa ON pa.usuario_id = c.paciente_id
             LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
             WHERE c.medico_id = :medico_id AND ec.nombre <> 'cancelada' $w
             GROUP BY WEEKDAY(c.fecha)"
        );
        $stmt->execute($p);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $dias[(int)$f['dia']] = (int)$f['total'];
        }
        return $dias;
    }

    public static function conteoSangrePacientes($medicoId): array {
        $stmt = conexion::conectar()->prepare(
            "SELECT COALESCE(ts.nombre, 'Sin registrar') AS tipo, COUNT(DISTINCT c.paciente_id) AS total
             FROM cita c
             INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             INNER JOIN usuario u ON u.id = c.paciente_id AND u.estado = 1
             LEFT JOIN paciente pa ON pa.usuario_id = c.paciente_id
             LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
             WHERE c.medico_id = :medico_id AND ec.nombre <> 'cancelada'
             GROUP BY COALESCE(ts.nombre, 'Sin registrar')"
        );
        $stmt->execute([':medico_id' => $medicoId]);
        $crudo = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) $crudo[$f['tipo']] = (int)$f['total'];

        $conteo = [];
        foreach (self::TIPOS_SANGRE as $t) $conteo[$t] = $crudo[$t] ?? 0;
        $conteo['Sin registrar'] = $crudo['Sin registrar'] ?? 0;
        return $conteo;
    }

    public static function pacientesPorSangre($medicoId, string $tipo, bool $incluirCompatibles = false): array {
        $tipos = $incluirCompatibles ? self::donantesPara($tipo) : ($tipo !== '' ? [$tipo] : []);
        if (!$tipos) return [];

        $p  = [':medico_id' => $medicoId];
        $ph = [];
        foreach (array_values($tipos) as $i => $t) {
            $ph[] = ":ts$i";
            $p[":ts$i"] = $t;
        }

        $stmt = conexion::conectar()->prepare(
            "SELECT u.id, u.nombre, u.apellido, u.ci, u.telefono, u.fecha_nac,
                    ts.nombre AS tipo_sangre,
                    MAX(CASE WHEN ec.nombre = 'completada' THEN c.fecha END) AS ultima_visita,
                    COUNT(*) AS total_citas
             FROM cita c
             INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             INNER JOIN usuario u ON u.id = c.paciente_id AND u.estado = 1
             INNER JOIN paciente pa ON pa.usuario_id = u.id
             INNER JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
             WHERE c.medico_id = :medico_id AND ec.nombre <> 'cancelada'
               AND ts.nombre IN (" . implode(',', $ph) . ")
             GROUP BY u.id, u.nombre, u.apellido, u.ci, u.telefono, u.fecha_nac, ts.nombre"
        );
        $stmt->execute($p);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filas as &$f) $f['exacto'] = ($f['tipo_sangre'] === $tipo);
        unset($f);

        usort($filas, function ($a, $b) {
            if ($a['exacto'] !== $b['exacto']) return $a['exacto'] ? -1 : 1;
            return strcmp((string)$a['apellido'] . $a['nombre'], (string)$b['apellido'] . $b['nombre']);
        });
        return $filas;
    }

    public static function pacientesParaFiltro($medicoId) {
        $sql = "SELECT DISTINCT u.id, u.nombre, u.apellido, u.ci
                FROM usuario u
                JOIN cita c ON c.paciente_id = u.id
                JOIN estado_cita ec ON ec.id = c.estado_cita_id
                WHERE c.medico_id = :medico_id AND ec.nombre = 'completada'
                ORDER BY u.apellido ASC";
        $stmt = conexion::conectar()->prepare($sql);
        $stmt->execute([':medico_id' => $medicoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
