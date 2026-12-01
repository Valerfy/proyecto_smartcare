<?php
/**
 * Configuración del envío de correos (código de recuperación de contraseña).
 *
 * NO escribas aquí tu contraseña real. Copia config/correo.local.example.php a
 * config/correo.local.php y pon tus datos allí (ese archivo está en .gitignore).
 *
 * Modos:
 *   'simulado' -> NO envía nada; escribe el correo (con el código) en storage/correo.log.
 *                 Es el modo por defecto: sirve para desarrollar sin configurar nada.
 *   'smtp'     -> envía el correo de verdad por SMTP (Gmail, Outlook, tu hosting, etc.).
 *
 * Seguridad de la conexión:
 *   'tls'     -> STARTTLS, puerto 587 (Gmail, Outlook).
 *   'ssl'     -> SSL directo, puerto 465.
 *   'ninguna' -> sin cifrado (solo para servidores locales de prueba como Mailpit/MailHog, puerto 1025).
 */
$config = [
    'modo'             => 'simulado',
    'host'             => 'smtp.gmail.com',
    'puerto'           => 587,
    'seguridad'        => 'tls',
    'usuario'          => '',                 // tu cuenta de correo (para Gmail: tucuenta@gmail.com)
    'clave'            => '',                 // contraseña de aplicación (Gmail) o contraseña SMTP
    'remitente'        => '',                 // si lo dejas vacío se usa 'usuario'
    'nombre_remitente' => 'SmartCare CNS',
    'verificar_ssl'    => true,               // pon false SOLO si XAMPP en Windows da error de certificado
    'timeout'          => 10,                 // segundos máximos de espera
];

$local = __DIR__ . '/correo.local.php';
if (is_file($local)) {
    $extra = require $local;
    if (is_array($extra)) {
        $config = array_merge($config, $extra);
    }
}
return $config;
