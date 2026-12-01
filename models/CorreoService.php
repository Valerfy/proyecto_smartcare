<?php
declare(strict_types=1);

/**
 * Envío de correos por SMTP con sockets nativos de PHP (no necesita Composer ni PHPMailer).
 * Nunca lanza excepciones ni rompe el flujo: si falla, lo registra y devuelve false.
 *
 * Configuración: config/correo.php (y tus datos reales en config/correo.local.php).
 */
class CorreoService {

    private static ?array $config = null;

    private static function config(): array {
        if (self::$config === null) {
            self::$config = require __DIR__ . '/../config/correo.php';
        }
        return self::$config;
    }

    /** Solo para pruebas: reemplaza la configuración cargada. */
    public static function setConfig(?array $config): void {
        self::$config = $config;
    }

    // ------------------------------------------------------------------
    //  Correos del sistema
    // ------------------------------------------------------------------

    public static function enviarCodigoRecuperacion(string $correo, string $nombre, string $codigo, int $minutos): bool {
        $asunto = 'Tu código de recuperación - SmartCare CNS';
        $texto  = "Hola $nombre,\n\n"
                . "Tu código para recuperar tu cuenta de SmartCare CNS es: $codigo\n\n"
                . "Vence en $minutos minutos. Si tú no lo solicitaste, ignora este mensaje: tu contraseña no cambiará.\n\n"
                . "Caja Nacional de Salud";
        return self::enviar($correo, $asunto, self::plantillaCodigo($nombre, $codigo, $minutos), $texto);
    }

    private static function plantillaCodigo(string $nombre, string $codigo, int $minutos): string {
        $n = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $c = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html lang="es"><body style="margin:0;padding:24px;background:#eef3f6;font-family:Arial,Helvetica,sans-serif;color:#0f172a">'
            . '<div style="max-width:460px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px;border:1px solid #e2e8f0">'
            . '<p style="margin:0 0 4px;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#0b6b57;font-weight:700">SmartCare CNS</p>'
            . '<h1 style="margin:0 0 16px;font-size:22px">Recupera tu cuenta</h1>'
            . '<p style="margin:0 0 20px;font-size:15px;line-height:1.5">Hola ' . $n . ', usa este código para crear una nueva contraseña:</p>'
            . '<p style="margin:0 0 20px;text-align:center;font-size:34px;font-weight:700;letter-spacing:10px;color:#004840;background:#f0f7f5;border-radius:12px;padding:16px 0">' . $c . '</p>'
            . '<p style="margin:0 0 8px;font-size:13px;color:#64748b">El código vence en ' . $minutos . ' minutos y solo se puede usar una vez.</p>'
            . '<p style="margin:0;font-size:13px;color:#64748b">Si tú no lo solicitaste, ignora este mensaje: tu contraseña no cambiará.</p>'
            . '</div></body></html>';
    }

    // ------------------------------------------------------------------
    //  Envío
    // ------------------------------------------------------------------

    /** Envía (o simula) un correo con versión HTML y texto plano. */
    public static function enviar(string $para, string $asunto, string $html, string $texto): bool {
        $para = trim(str_replace(["\r", "\n"], '', $para));
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            self::log('OMITIDO', $para, 'Correo de destino no válido');
            return false;
        }

        $cfg  = self::config();
        $modo = $cfg['modo'] ?? 'simulado';

        if ($modo === 'simulado') {
            self::log('SIMULADO', $para, $asunto . ' | ' . trim((string)preg_replace('/\s+/u', ' ', $texto)));
            return true;
        }
        if ($modo !== 'smtp') {
            self::log('ERROR', $para, "Modo de correo desconocido: $modo");
            return false;
        }

        try {
            self::enviarSmtp($cfg, $para, $asunto, $html, $texto);
        } catch (Throwable $e) {
            self::log('ERROR', $para, $e->getMessage());
            return false;
        }
        self::log('ENVIADO', $para, $asunto);
        return true;
    }

    /** Habla SMTP con el servidor. Lanza RuntimeException si algo falla. */
    private static function enviarSmtp(array $cfg, string $para, string $asunto, string $html, string $texto): void {
        $host      = trim((string)($cfg['host'] ?? ''));
        $puerto    = (int)($cfg['puerto'] ?? 587);
        $seguridad = (string)($cfg['seguridad'] ?? 'tls');
        $timeout   = max(1, (int)($cfg['timeout'] ?? 10));
        $usuario   = (string)($cfg['usuario'] ?? '');
        $clave     = (string)($cfg['clave'] ?? '');
        $remitente = trim((string)(($cfg['remitente'] ?? '') !== '' ? $cfg['remitente'] : $usuario));

        if ($host === '' || !filter_var($remitente, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Falta host o un remitente válido en config/correo.local.php');
        }
        if (!in_array($seguridad, ['tls', 'ssl', 'ninguna'], true)) {
            throw new RuntimeException("Valor de 'seguridad' no válido: $seguridad");
        }

        $verificar = (bool)($cfg['verificar_ssl'] ?? true);
        $contexto  = stream_context_create(['ssl' => [
            'verify_peer'      => $verificar,
            'verify_peer_name' => $verificar,
            'SNI_enabled'      => true,
            'peer_name'        => $host,
        ]]);

        $destino = ($seguridad === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $puerto;
        $errno   = 0;
        $errstr  = '';
        $fp = @stream_socket_client($destino, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $contexto);
        if (!$fp) {
            throw new RuntimeException("No se pudo conectar a $host:$puerto ($errstr)");
        }
        stream_set_timeout($fp, $timeout);

        try {
            $nombreEquipo = preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['SERVER_NAME'] ?? ''));
            if ($nombreEquipo === '' || $nombreEquipo === null) {
                $nombreEquipo = 'localhost';
            }

            self::esperar($fp, [220]);
            self::comando($fp, "EHLO $nombreEquipo", [250]);

            if ($seguridad === 'tls') {
                self::comando($fp, 'STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('No se pudo activar el cifrado TLS (revisa el certificado o pon verificar_ssl en false para probar)');
                }
                self::comando($fp, "EHLO $nombreEquipo", [250]);
            }

            if ($usuario !== '') {
                self::comando($fp, 'AUTH LOGIN', [334]);
                self::comando($fp, base64_encode($usuario), [334]);
                self::comando($fp, base64_encode($clave), [235]);
            }

            self::comando($fp, "MAIL FROM:<$remitente>", [250]);
            self::comando($fp, "RCPT TO:<$para>", [250, 251]);
            self::comando($fp, 'DATA', [354]);

            $mensaje = self::construirMensaje(
                $remitente, (string)($cfg['nombre_remitente'] ?? ''), $para, $asunto, $html, $texto
            );
            // "dot-stuffing": una línea que empiece con "." se duplica para no cerrar el DATA antes de tiempo
            $mensaje = (string)preg_replace('/^\./m', '..', $mensaje);
            fwrite($fp, $mensaje . "\r\n.\r\n");
            self::esperar($fp, [250]);

            try {
                self::comando($fp, 'QUIT', [221]);
            } catch (Throwable $e) {
                // si el servidor cierra sin responder al QUIT no importa: el correo ya fue aceptado
            }
        } finally {
            fclose($fp);
        }
    }

    /** Lee la respuesta del servidor (puede venir en varias líneas) y valida su código. */
    private static function esperar($fp, array $validos): string {
        $respuesta = '';
        while (($linea = fgets($fp, 515)) !== false) {
            $respuesta .= $linea;
            if (preg_match('/^\d{3}(?:[ \r\n]|$)/', $linea)) {
                break; // última línea de la respuesta ("250 ..." en vez de "250-...")
            }
        }
        if ($respuesta === '') {
            throw new RuntimeException('El servidor SMTP no respondió (tiempo agotado)');
        }
        $codigo = (int)substr($respuesta, 0, 3);
        if (!in_array($codigo, $validos, true)) {
            throw new RuntimeException('SMTP respondió: ' . trim($respuesta));
        }
        return $respuesta;
    }

    private static function comando($fp, string $comando, array $validos): string {
        fwrite($fp, $comando . "\r\n");
        return self::esperar($fp, $validos);
    }

    // ------------------------------------------------------------------
    //  Armado del mensaje (público para poder probarlo sin servidor)
    // ------------------------------------------------------------------

    public static function construirMensaje(string $de, string $nombreDe, string $para, string $asunto,
                                            string $html, string $texto, ?string $limite = null): string {
        $limite = $limite ?? ('=_sc_' . bin2hex(random_bytes(12)));
        $nombre = self::cabeceraNombre($nombreDe);
        $dominio = substr((string)strrchr($de, '@'), 1);

        $cabeceras = [
            'Date: ' . date('r'),
            'From: ' . ($nombre !== '' ? "$nombre <$de>" : "<$de>"),
            "To: <$para>",
            'Subject: ' . self::codificarCabecera($asunto),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . ($dominio !== '' ? $dominio : 'localhost') . '>',
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"$limite\"",
        ];

        $cuerpo = "--$limite\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto), 76, "\r\n")
            . "--$limite\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . "--$limite--\r\n";

        return implode("\r\n", $cabeceras) . "\r\n\r\n" . $cuerpo;
    }

    /** Codifica un texto de cabecera (asunto) para que admita tildes y ñ. */
    public static function codificarCabecera(string $texto): string {
        $texto = trim((string)preg_replace('/[\r\n]+/', ' ', $texto));
        if (preg_match('/[^\x20-\x7E]/', $texto)) {
            return '=?UTF-8?B?' . base64_encode($texto) . '?=';
        }
        return $texto;
    }

    private static function cabeceraNombre(string $nombre): string {
        $nombre = trim((string)preg_replace('/[\r\n]+/', ' ', $nombre));
        if ($nombre === '') {
            return '';
        }
        if (preg_match('/[^\x20-\x7E]/', $nombre)) {
            return '=?UTF-8?B?' . base64_encode($nombre) . '?=';
        }
        return '"' . addcslashes($nombre, '"\\') . '"';
    }

    private static function log(string $estado, string $destino, string $detalle): void {
        $dir = __DIR__ . '/../storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $linea = '[' . date('Y-m-d H:i:s') . "] $estado $destino - $detalle" . PHP_EOL;
        @file_put_contents($dir . '/correo.log', $linea, FILE_APPEND | LOCK_EX);
    }
}
