<?php
/**
 * PRUEBA UNITARIA — Requerimiento: Notificaciones por WhatsApp
 * Prueba la normalización del celular y el armado del mensaje (sin internet ni BD).
 *
 * Ejecutar:  php tests/test_whatsapp.php
 */
require_once __DIR__ . '/Prueba.php';
require_once __DIR__ . '/../models/WhatsAppService.php';

Prueba::titulo('WhatsApp: normalización del celular');
Prueba::caso('Celular de 8 dígitos recibe código de país', '59172345604', WhatsAppService::normalizarTelefono('72345604'));
Prueba::caso('Acepta +591 con espacios y guiones',          '59160123409', WhatsAppService::normalizarTelefono('+591 6012-3409'));
Prueba::caso('Acepta prefijo 00591',                        '59172345604', WhatsAppService::normalizarTelefono('0059172345604'));
Prueba::caso('Teléfono fijo (empieza con 2) no sirve',      null,          WhatsAppService::normalizarTelefono('2412345'));
Prueba::caso('Vacío devuelve null',                         null,          WhatsAppService::normalizarTelefono(''));
Prueba::caso('NULL devuelve null',                          null,          WhatsAppService::normalizarTelefono(null));

Prueba::titulo('WhatsApp: armado del mensaje');
$cfgPlantilla = ['modo' => 'plantilla', 'plantilla' => 'hello_world', 'plantilla_idioma' => 'en_US', 'plantilla_params' => false];
$p = WhatsAppService::construirPayload('59172345604', 'Juan', 'Cita agendada', 'Tu cita es el 20/11/2026', $cfgPlantilla);
Prueba::caso('Plantilla hello_world va sin parámetros', ['template', 'hello_world', false], [$p['type'], $p['template']['name'], isset($p['template']['components'])]);

$cfgParams = $cfgPlantilla + [];
$cfgParams['plantilla_params'] = true;
$p = WhatsAppService::construirPayload('59172345604', 'Juan', 'Cita agendada', "Línea 1\nLínea 2", $cfgParams);
Prueba::caso('Plantilla con parámetros quita saltos de línea', 'Cita agendada: Línea 1 Línea 2', $p['template']['components'][0]['parameters'][1]['text']);

$p = WhatsAppService::construirPayload('59172345604', 'Juan', 'Cita agendada', 'Hola', ['modo' => 'texto']);
Prueba::caso('Modo texto envía mensaje libre', 'text', $p['type']);

Prueba::titulo('WhatsApp: modo simulado');
WhatsAppService::setConfig($cfgPlantilla + ['modo' => 'simulado', 'codigo_pais' => '591']);
Prueba::caso('Simulado devuelve true sin llamar a Meta', true, WhatsAppService::enviar('72345604', 'Juan', 'Prueba', 'Mensaje'));
Prueba::caso('Teléfono inválido devuelve false', false, WhatsAppService::enviar('2412345', 'Juan', 'Prueba', 'Mensaje'));
WhatsAppService::setConfig(null);

if (Prueba::esEjecucionDirecta(__FILE__)) {
    exit(Prueba::resumen());
}
