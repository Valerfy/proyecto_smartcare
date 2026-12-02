<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Notificaciones para el administrador (p. ej. cuando un médico acepta o rechaza
 * una cita reasignada). La tabla `notificacion` original es solo de pacientes,
 * por eso estas van en su propia tabla.
 */
class NotificacionAdminModel {

    private static bool $tablaLista = false;

    /** Crea la tabla si no existe (también está en database/migracion_reasignacion.sql). */
    public static function asegurarTabla(): void {
        if (self::$tablaLista) return;
        self::$tablaLista = true;
        try {
            conexion::conectar()->exec(
                "CREATE TABLE IF NOT EXISTS notificacion_admin (
                    id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    cita_id   INT UNSIGNED NULL,
                    tipo      VARCHAR(20)  NOT NULL DEFAULT 'info',
                    titulo    VARCHAR(150) NOT NULL,
                    mensaje   TEXT NULL,
                    leida     TINYINT(1)   NOT NULL DEFAULT 0,
                    creado_en TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY idx_notif_admin_leida (leida, creado_en)
                 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $e) {
            error_log('notificacion_admin: ' . $e->getMessage() . ' (ejecuta database/migracion_reasignacion.sql)');
        }
    }

    /** tipo: info | exito | advertencia | peligro. Nunca lanza excepción. */
    public static function crear(string $titulo, string $mensaje, string $tipo = 'info', ?int $citaId = null): void {
        self::asegurarTabla();
        try {
            $stmt = conexion::conectar()->prepare(
                "INSERT INTO notificacion_admin (cita_id, tipo, titulo, mensaje) VALUES (:c, :t, :ti, :m)"
            );
            $stmt->execute([':c' => $citaId, ':t' => $tipo, ':ti' => $titulo, ':m' => $mensaje]);
        } catch (Throwable $e) {
            error_log('NotificacionAdminModel::crear: ' . $e->getMessage());
        }
    }

    public static function contarNoLeidas(): int {
        self::asegurarTabla();
        try {
            return (int)conexion::conectar()->query("SELECT COUNT(*) FROM notificacion_admin WHERE leida = 0")->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function recientes(int $limite = 15): array {
        self::asegurarTabla();
        try {
            $stmt = conexion::conectar()->prepare(
                "SELECT id, cita_id, tipo, titulo, mensaje, leida, creado_en
                 FROM notificacion_admin ORDER BY creado_en DESC, id DESC LIMIT :l"
            );
            $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function marcarTodasLeidas(): void {
        self::asegurarTabla();
        try {
            conexion::conectar()->exec("UPDATE notificacion_admin SET leida = 1 WHERE leida = 0");
        } catch (Throwable $e) {
            error_log('NotificacionAdminModel::marcarTodasLeidas: ' . $e->getMessage());
        }
    }
}
