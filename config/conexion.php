<?php
declare(strict_types=1);
class conexion {
    public static function conectar() {
        $host     = "localhost";
        $db       = "cns_sistema_v2";
        $user     = "root";
        $password = "";

        // Los triggers de auditoría leen estas variables de sesión de MySQL
        // para saber QUÉ usuario de la aplicación y desde QUÉ IP hizo el cambio.
        $uid = (int)($_SESSION['usuario_id'] ?? 0);
        $ip  = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
        // La sesión de MySQL usa la MISMA zona horaria que PHP (index.php: America/La_Paz).
        // Sin esto, CURDATE()/NOW() de MySQL pueden dar otro "hoy" que el calendario de PHP
        // y las tarjetas "Citas de Hoy" / "Atendidos" quedan en 0 aunque haya citas.
        $zona = date('P');   // ej: -04:00
        $init = "SET time_zone = '" . $zona . "', @app_usuario_id = " . ($uid > 0 ? $uid : "NULL")
              . ", @app_ip = " . ($ip !== false ? "'" . $ip . "'" : "NULL");

        try {
            $conexion = new PDO(
                "mysql:host=$host;dbname=$db;charset=utf8mb4",
                $user,
                $password,
                [PDO::MYSQL_ATTR_INIT_COMMAND => $init]
            );
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $conexion;
        } catch (PDOException $e) {
            // El detalle técnico (host, usuario, BD) va solo al registro del servidor, nunca al navegador.
            error_log('[SmartCare] Error de conexión a la base de datos: ' . $e->getMessage());
            if (!headers_sent()) { http_response_code(503); }
            die('El servicio no está disponible en este momento. Inténtalo de nuevo más tarde.');
        }
    }
} 
?>
