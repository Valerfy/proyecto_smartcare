<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Lectura de la bitácora de auditoría (tabla `auditoria`).
 * Los registros los escriben los triggers trg_*_aud_*; esta clase solo los consulta.
 */
class AuditoriaModel {

    public const OPERACIONES = ['INSERT', 'UPDATE', 'DELETE'];

    /** Fecha 'Y-m-d' válida o null. */
    private static function fechaOpcional($valor): ?string {
        $valor = is_string($valor) ? trim($valor) : '';
        if ($valor === '') return null;
        $dt = DateTime::createFromFormat('Y-m-d', $valor);
        return ($dt && $dt->format('Y-m-d') === $valor) ? $valor : null;
    }

    /**
     * Lista eventos con el procedimiento almacenado sp_listar_auditoria.
     * Filtros (todos opcionales): tabla, operacion, usuario_id, desde, hasta.
     */
    public static function listar(array $f = [], int $limite = 200): array {
        $tabla = (string)($f['tabla'] ?? '');
        if ($tabla !== '' && !in_array($tabla, self::tablas(), true)) {
            $tabla = '';
        }
        $operacion = strtoupper((string)($f['operacion'] ?? ''));
        if (!in_array($operacion, self::OPERACIONES, true)) {
            $operacion = '';
        }
        $usuarioId = (int)($f['usuario_id'] ?? 0);

        $conexion = conexion::conectar();
        $stmt = $conexion->prepare("CALL sp_listar_auditoria(:tabla, :operacion, :usuario, :desde, :hasta, :limite)");
        $stmt->bindValue(':tabla',     $tabla !== '' ? $tabla : null);
        $stmt->bindValue(':operacion', $operacion !== '' ? $operacion : null);
        $stmt->bindValue(':usuario',   $usuarioId > 0 ? $usuarioId : null,
                         $usuarioId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':desde',     self::fechaOpcional($f['desde'] ?? null));
        $stmt->bindValue(':hasta',     self::fechaOpcional($f['hasta'] ?? null));
        $stmt->bindValue(':limite',    max(1, min($limite, 1000)), PDO::PARAM_INT);
        $stmt->execute();
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        return $filas;
    }

    /** Totales de la bitácora (sin filtros). */
    public static function estadisticas(): array {
        $conexion = conexion::conectar();
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(operacion = 'INSERT'), 0) AS inserts,
                       COALESCE(SUM(operacion = 'UPDATE'), 0) AS updates,
                       COALESCE(SUM(operacion = 'DELETE'), 0) AS deletes,
                       COALESCE(SUM(DATE(fecha) = CURDATE()), 0) AS hoy
                FROM auditoria";
        return $conexion->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

    /** Tablas que tienen eventos registrados. */
    public static function tablas(): array {
        $conexion = conexion::conectar();
        return $conexion->query("SELECT DISTINCT tabla FROM auditoria ORDER BY tabla")
                        ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Usuarios de la aplicación que han realizado cambios. */
    public static function usuarios(): array {
        $conexion = conexion::conectar();
        $sql = "SELECT DISTINCT a.usuario_app_id AS id, CONCAT(u.nombre, ' ', u.apellido) AS nombre
                FROM auditoria a
                JOIN usuario u ON u.id = a.usuario_app_id
                ORDER BY nombre";
        return $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compara el JSON anterior/nuevo y devuelve [campo => [antes, después]].
     * INSERT: solo valores nuevos · DELETE: solo valores anteriores ·
     * UPDATE: únicamente los campos que cambiaron.
     */
    public static function diferencias(?string $anteriores, ?string $nuevos, string $operacion): array {
        $ant = $anteriores ? (json_decode($anteriores, true) ?: []) : [];
        $nue = $nuevos     ? (json_decode($nuevos, true)     ?: []) : [];
        $res = [];
        foreach (array_unique(array_merge(array_keys($ant), array_keys($nue))) as $campo) {
            $a = $ant[$campo] ?? null;
            $n = $nue[$campo] ?? null;
            if ($operacion === 'UPDATE' && $a === $n) continue;
            $res[$campo] = [$a, $n];
        }
        return $res;
    }
}
