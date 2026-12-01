<?php
/**
 * Configuración de WhatsApp (Meta Cloud API).
 *
 * NO escribas aquí tu token real. Copia los valores que quieras cambiar a
 * config/whatsapp.local.php (ese archivo está en .gitignore y no se sube a GitHub).
 *
 * Modos:
 *   'simulado'  -> NO envía nada; solo escribe en storage/whatsapp.log (por defecto, seguro).
 *   'texto'     -> mensaje libre. Meta solo lo entrega si el paciente escribió al número
 *                  en las últimas 24 h (útil para la demo: manda "hola" al número de prueba).
 *   'plantilla' -> mensaje con plantilla aprobada (funciona siempre, es lo correcto en producción).
 */
$config = [
    'modo'             => 'simulado',
    'token'            => '',                 // Token de acceso (Meta for Developers > WhatsApp > API Setup)
    'phone_number_id'  => '',                 // "Phone number ID" del número de prueba
    'api_version'      => 'v21.0',
    'codigo_pais'      => '591',              // Bolivia
    'plantilla'        => 'hello_world',      // 'hello_world' viene lista; luego crea 'notificacion_smartcare'
    'plantilla_idioma' => 'en_US',            // hello_world es en_US; tu plantilla propia: 'es'
    'plantilla_params' => false,              // false para hello_world; true para la plantilla propia (2 variables)
    'timeout'          => 5,                  // segundos máximos de espera (para no congelar la página)
];

$local = __DIR__ . '/whatsapp.local.php';
if (is_file($local)) {
    $extra = require $local;
    if (is_array($extra)) {
        $config = array_merge($config, $extra);
    }
}
return $config;
