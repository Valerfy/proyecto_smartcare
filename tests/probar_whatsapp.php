<?php
require_once __DIR__ . '/../models/WhatsAppService.php';
$tel = $argv[1] ?? '';
$ok  = WhatsAppService::enviar($tel, 'Prueba', 'Cita agendada', 'Mensaje de prueba de SmartCare');
echo $ok ? "Enviado. Revisa tu WhatsApp.\n" : "Falló. Mira storage/whatsapp.log\n";