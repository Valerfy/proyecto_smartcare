<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Optimización con triggers: la tabla `resumen_medico` se mantiene sola (triggers
 * trg_cita_opt_*, trg_medico_opt_insert) y evita agrupar toda la tabla `cita`.
 */
class OptimizacionModel {

    /** Forma "costosa": recorre y agrupa todas las citas en cada consulta. */
    private const SQL_DIRECTA =
        "SELECT c.medico_id,
                COUNT(*)                          AS total_citas,
                SUM(ec.nombre = 'pendiente')      AS pendientes,
                SUM(ec.nombre = 'confirmada')     AS confirmadas,
                SUM(ec.nombre = 'completada')     AS completadas,
                SUM(ec.nombre = 'cancelada')      AS canceladas
         FROM cita c
         JOIN estado_cita ec ON ec.id = c.estado_cita_id
         GROUP BY c.medico_id";

    /** Forma optimizada: lee una fila por médico de la tabla precalculada. */
    private const SQL_RESUMEN =
        "SELECT medico_id, total_citas, pendientes, confirmadas, completadas, canceladas
         FROM resumen_medico";

    /** Resumen por médico leído de la tabla mantenida por los triggers. */
    public static function resumenMedicos(): array {
        $conexion = conexion::conectar();
        $sql = "SELECT r.medico_id, CONCAT(u.nombre, ' ', u.apellido) AS medico, e.nombre AS especialidad,
                       r.total_citas, r.pendientes, r.confirmadas, r.completadas, r.canceladas,
                       r.ultima_actualizacion
                FROM resumen_medico r
                JOIN usuario u      ON u.id = r.medico_id
                JOIN medico m       ON m.usuario_id = r.medico_id
                JOIN especialidad e ON e.id = m.especialidad_id
                ORDER BY r.total_citas DESC, medico";
        return $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Recalcula todo el resumen con sp_reconstruir_resumen_medico. */
    public static function reconstruir(): void {
        $conexion = conexion::conectar();
        $conexion->exec("CALL sp_reconstruir_resumen_medico()");
    }

    /** Cantidad de médicos cuyo resumen NO coincide con el conteo real (debe ser 0). */
    public static function inconsistencias(): int {
        $conexion = conexion::conectar();
        $sql = "SELECT COUNT(*)
                FROM (" . self::SQL_DIRECTA . ") d
                LEFT JOIN resumen_medico r ON r.medico_id = d.medico_id
                WHERE r.medico_id IS NULL
                   OR r.total_citas  <> d.total_citas
                   OR r.pendientes   <> d.pendientes
                   OR r.confirmadas  <> d.confirmadas
                   OR r.completadas  <> d.completadas
                   OR r.canceladas   <> d.canceladas";
        return (int)$conexion->query($sql)->fetchColumn();
    }

    /** Mide ambas formas ($iteraciones veces cada una) y devuelve tiempos y plan de ejecución. */
    public static function comparar(int $iteraciones = 300): array {
        $iteraciones = max(1, min($iteraciones, 2000));
        $conexion    = conexion::conectar();
        $resultado   = [];

        foreach (['directa' => self::SQL_DIRECTA, 'resumen' => self::SQL_RESUMEN] as $clave => $sql) {
            $conexion->query($sql)->fetchAll();              // calienta la caché
            $t0 = microtime(true);
            for ($i = 0; $i < $iteraciones; $i++) {
                $conexion->query($sql)->fetchAll();
            }
            $ms = (microtime(true) - $t0) * 1000;
            $resultado[$clave] = [
                'total_ms'  => $ms,
                'medio_ms'  => $ms / $iteraciones,
                'explain'   => $conexion->query('EXPLAIN ' . $sql)->fetchAll(PDO::FETCH_ASSOC),
            ];
        }

        $resultado['iteraciones'] = $iteraciones;
        $resultado['veces_mas_rapido'] = $resultado['resumen']['total_ms'] > 0
            ? $resultado['directa']['total_ms'] / $resultado['resumen']['total_ms']
            : 0.0;
        return $resultado;
    }

    /** Índices de optimización (idx_*) de las tablas más consultadas. */
    public static function indices(): array {
        $conexion = conexion::conectar();
        $sql = "SELECT TABLE_NAME AS tabla, INDEX_NAME AS indice,
                       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ', ') AS columnas
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME IN ('cita', 'usuario', 'auditoria')
                  AND INDEX_NAME LIKE 'idx\\_%'
                GROUP BY TABLE_NAME, INDEX_NAME
                ORDER BY TABLE_NAME, INDEX_NAME";
        return $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
