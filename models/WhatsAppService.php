<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Envío de notificaciones por WhatsApp (Meta Cloud API) desde PHP con cURL.
 * Nunca lanza excepciones ni rompe el flujo: si falla, lo registra y devuelve false.
 */
class WhatsAppService {

    private static ?array $config = null;

    private static function config(): array {
        if (self::$config === null) {
            self::$config = require __DIR__ . '/../config/whatsapp.php';
        }
        return self::$config;
    }

    /** Solo para pruebas: reemplaza la configuración cargada. */
    public static function setConfig(?array $config): void {
        self::$config = $config;
    }

    /**
     * Convierte un celular boliviano al formato internacional sin '+' (ej. 59172345604).
     * Devuelve null si no parece un celular (los fijos 2/3/4 no tienen WhatsApp).
     */
    public static function normalizarTelefono(?string $telefono, string $codigoPais = '591'): ?string {
        $n = preg_replace('/\D+/', '', (string)$telefono);
        if ($n === '' || $n === null) {
            return null;
        }
        if (strpos($n, '00') === 0) {
            $n = substr($n, 2);
        }
        if (strpos($n, $codigoPais) === 0 && strlen($n) === strlen($codigoPais) + 8) {
            $n = substr($n, strlen($codigoPais));
        }
        if (!preg_match('/^[67]\d{7}$/', $n)) {
            return null;
        }
        return $codigoPais . $n;
    }

    /** Limpia texto para parámetros de plantilla (Meta no admite saltos de línea ni espacios múltiples). */
    private static function limpiar(string $texto): string {
        $texto = preg_replace('/\s+/u', ' ', $texto);
        return trim((string)$texto);
    }

    /** Arma el JSON que se enviará a Meta según el modo configurado. */
    public static function construirPayload(string $destino, string $nombre, string $titulo, string $mensaje, array $cfg): array {
        if (($cfg['modo'] ?? '') === 'texto') {
            return [
                'messaging_product' => 'whatsapp',
                'to'   => $destino,
                'type' => 'text',
                'text' => ['body' => "🏥 SmartCare CNS\n*" . $titulo . "*\n" . $mensaje],
            ];
        }
        $template = [
            'name'     => $cfg['plantilla'],
            'language' => ['code' => $cfg['plantilla_idioma']],
        ];
        if (!empty($cfg['plantilla_params'])) {
            $template['components'] = [[
                'type'       => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => self::limpiar($nombre)],
                    ['type' => 'text', 'text' => self::limpiar($titulo . ': ' . $mensaje)],
                ],
            ]];
        }
        return [
            'messaging_product' => 'whatsapp',
            'to'       => $destino,
            'type'     => 'template',
            'template' => $template,
        ];
    }

    /** Envía una notificación al paciente (busca su celular en la tabla usuario). */
    public static function notificarPaciente(int $pacienteId, string $titulo, string $mensaje): bool {
        try {
            $db = conexion::conectar();
            $st = $db->prepare("SELECT nombre, telefono FROM usuario WHERE id = :id AND estado = 1");
            $st->execute([':id' => $pacienteId]);
            $u = $st->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('WhatsApp: no se pudo leer al paciente: ' . $e->getMessage());
            return false;
        }
        if (!$u) {
            return false;
        }
        return self::enviar((string)$u['telefono'], (string)$u['nombre'], $titulo, $mensaje);
    }

    /** Envía (o simula) un mensaje a un celular. */
    public static function enviar(string $telefono, string $nombre, string $titulo, string $mensaje): bool {
        $cfg     = self::config();
        $destino = self::normalizarTelefono($telefono, (string)$cfg['codigo_pais']);
        if ($destino === null) {
            self::log('OMITIDO', $telefono, 'Teléfono no válido para WhatsApp');
            return false;
        }

        $modo = $cfg['modo'] ?? 'simulado';
        if ($modo === 'simulado') {
            self::log('SIMULADO', $destino, $titulo . ' | ' . $mensaje);
            return true;
        }
        if (empty($cfg['token']) || empty($cfg['phone_number_id']) || !function_exists('curl_init')) {
            self::log('ERROR', $destino, 'Falta token, phone_number_id o la extensión cURL');
            return false;
        }

        $payload = self::construirPayload($destino, $nombre, $titulo, $mensaje, $cfg);
        $url     = 'https://graph.facebook.com/' . $cfg['api_version'] . '/' . $cfg['phone_number_id'] . '/messages';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $cfg['token'],
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => (int)$cfg['timeout'],
            CURLOPT_TIMEOUT        => (int)$cfg['timeout'],
        ]);
        $respuesta = curl_exec($ch);
        $codigo    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errCurl   = curl_error($ch);
        curl_close($ch);

        if ($respuesta === false || $codigo < 200 || $codigo >= 300) {
            self::log('ERROR', $destino, "HTTP $codigo " . ($errCurl ?: (string)$respuesta));
            return false;
        }
        self::log('ENVIADO', $destino, $titulo);
        return true;
    }

    private static function log(string $estado, string $destino, string $detalle): void {
        $dir = __DIR__ . '/../storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $linea = '[' . date('Y-m-d H:i:s') . "] $estado $destino - $detalle" . PHP_EOL;
        @file_put_contents($dir . '/whatsapp.log', $linea, FILE_APPEND | LOCK_EX);
    }
}
