<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Códigos de un solo uso para recuperar la contraseña.
 *  - El código tiene 6 dígitos y se guarda SOLO como hash (nunca en claro).
 *  - Vence a los 10 minutos y se bloquea tras 5 intentos fallidos.
 *  - Se limita cuántos códigos se pueden pedir (1 por minuto y 5 por hora por usuario).
 */
class RecuperacionModel {

    public const CODIGO_DIGITOS    = 6;
    public const VIGENCIA_SEG      = 600;  // el código vence a los 10 minutos
    public const MAX_INTENTOS      = 5;    // intentos fallidos por código
    public const REENVIO_SEG       = 60;   // espera mínima entre un código y el siguiente
    public const MAX_POR_HORA      = 5;    // códigos máximos por usuario en una hora
    public const VENTANA_CLAVE_SEG = 600;  // tiempo para escribir la nueva contraseña tras validar el código

    private static bool $tablaLista = false;

    // ------------------------------------------------------------------
    //  Lógica pura (no necesita base de datos)
    // ------------------------------------------------------------------

    /** Código aleatorio de 6 dígitos (con ceros a la izquierda, ej. 004821). */
    public static function generarCodigo(): string {
        $max = (10 ** self::CODIGO_DIGITOS) - 1;
        return str_pad((string)random_int(0, $max), self::CODIGO_DIGITOS, '0', STR_PAD_LEFT);
    }

    public static function hashCodigo(string $codigo): string {
        return password_hash($codigo, PASSWORD_DEFAULT);
    }

    public static function codigoCoincide(string $codigo, string $hash): bool {
        return password_verify($codigo, $hash);
    }

    /**
     * Decide qué pasa con un intento sobre una fila de recuperacion_clave.
     * @return string 'ok' | 'vencido' | 'bloqueado' | 'invalido'
     */
    public static function evaluarIntento(array $fila, string $codigo, int $ahora): string {
        if ((int)$fila['usado'] === 1) {
            return 'invalido';
        }
        if ($ahora >= (int)$fila['expira_ts']) {
            return 'vencido';
        }
        if ((int)$fila['intentos'] >= self::MAX_INTENTOS) {
            return 'bloqueado';
        }
        return self::codigoCoincide($codigo, (string)$fila['codigo_hash']) ? 'ok' : 'invalido';
    }

    /** juan.perez@gmail.com -> j***@gmail.com */
    public static function enmascararCorreo(string $correo): string {
        $partes = explode('@', $correo, 2);
        if (count($partes) !== 2 || $partes[0] === '') {
            return $correo;
        }
        return mb_substr($partes[0], 0, 1) . '***@' . $partes[1];
    }

    // ------------------------------------------------------------------
    //  Base de datos
    // ------------------------------------------------------------------

    /** Crea la tabla si todavía no existe (por si no se ejecutó la migración SQL). */
    public static function asegurarTabla(): void {
        if (self::$tablaLista) {
            return;
        }
        conexion::conectar()->exec(
            "CREATE TABLE IF NOT EXISTS recuperacion_clave (
                id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                usuario_id  INT UNSIGNED NOT NULL,
                codigo_hash VARCHAR(255) NOT NULL,
                expira_ts   INT UNSIGNED NOT NULL,
                creado_ts   INT UNSIGNED NOT NULL,
                intentos    TINYINT UNSIGNED NOT NULL DEFAULT 0,
                usado       TINYINT(1) NOT NULL DEFAULT 0,
                creado_en   TIMESTAMP NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (id),
                KEY idx_recuperacion_usuario (usuario_id, usado),
                CONSTRAINT fk_recuperacion_usuario FOREIGN KEY (usuario_id)
                    REFERENCES usuario (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::$tablaLista = true;
    }

    /**
     * Genera un código nuevo para el usuario, invalida los anteriores y devuelve el código EN CLARO
     * (para enviarlo por correo). Devuelve null si pidió otro hace menos de un minuto o si superó
     * el máximo por hora: en ese caso no se genera nada.
     */
    public static function emitir(int $usuarioId, int $ahora): ?string {
        self::asegurarTabla();
        $db = conexion::conectar();

        $st = $db->prepare(
            "SELECT COUNT(*) AS total, COALESCE(MAX(creado_ts), 0) AS ultimo
             FROM recuperacion_clave
             WHERE usuario_id = :u AND creado_ts > :desde"
        );
        $st->execute([':u' => $usuarioId, ':desde' => $ahora - 3600]);
        $f = $st->fetch(PDO::FETCH_ASSOC);

        if ((int)$f['total'] >= self::MAX_POR_HORA) {
            return null;
        }
        if ($ahora - (int)$f['ultimo'] < self::REENVIO_SEG) {
            return null;
        }

        $db->prepare("UPDATE recuperacion_clave SET usado = 1 WHERE usuario_id = :u AND usado = 0")
           ->execute([':u' => $usuarioId]);

        $codigo = self::generarCodigo();
        $db->prepare(
            "INSERT INTO recuperacion_clave (usuario_id, codigo_hash, expira_ts, creado_ts)
             VALUES (:u, :h, :e, :c)"
        )->execute([
            ':u' => $usuarioId,
            ':h' => self::hashCodigo($codigo),
            ':e' => $ahora + self::VIGENCIA_SEG,
            ':c' => $ahora,
        ]);

        return $codigo;
    }

    /**
     * Revisa el código que escribió el usuario contra el último código vigente.
     * @return array{estado:string, restantes:int}  estado: ok | vencido | bloqueado | invalido
     */
    public static function verificar(int $usuarioId, string $codigo, int $ahora): array {
        self::asegurarTabla();
        $db = conexion::conectar();

        $st = $db->prepare(
            "SELECT * FROM recuperacion_clave
             WHERE usuario_id = :u AND usado = 0
             ORDER BY id DESC LIMIT 1"
        );
        $st->execute([':u' => $usuarioId]);
        $fila = $st->fetch(PDO::FETCH_ASSOC);
        if (!$fila) {
            return ['estado' => 'invalido', 'restantes' => 0];
        }

        $estado = self::evaluarIntento($fila, $codigo, $ahora);

        if ($estado === 'ok') {
            // Se marca como usado solo si nadie más lo usó antes (un código sirve una sola vez).
            $upd = $db->prepare("UPDATE recuperacion_clave SET usado = 1 WHERE id = :id AND usado = 0");
            $upd->execute([':id' => $fila['id']]);
            if ($upd->rowCount() !== 1) {
                return ['estado' => 'invalido', 'restantes' => 0];
            }
            return ['estado' => 'ok', 'restantes' => 0];
        }

        if ($estado === 'invalido') {
            $db->prepare("UPDATE recuperacion_clave SET intentos = intentos + 1 WHERE id = :id")
               ->execute([':id' => $fila['id']]);
            $restantes = max(0, self::MAX_INTENTOS - ((int)$fila['intentos'] + 1));
            return ['estado' => $restantes === 0 ? 'bloqueado' : 'invalido', 'restantes' => $restantes];
        }

        return ['estado' => $estado, 'restantes' => 0];
    }

    /** Deja sin efecto todos los códigos pendientes del usuario. */
    public static function anular(int $usuarioId): void {
        self::asegurarTabla();
        conexion::conectar()
            ->prepare("UPDATE recuperacion_clave SET usado = 1 WHERE usuario_id = :u AND usado = 0")
            ->execute([':u' => $usuarioId]);
    }
}
