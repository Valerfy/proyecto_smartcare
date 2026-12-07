<?php
// Prueba de integración FASE 1 (ausencias). Requiere BD cns_sistema_v2 cargada.
// Uso:  php tests/test_fase1_ausencias.php
// Los modelos abren su propia conexión, por lo que los datos de prueba se confirman y se BORRAN al final (cita marcada TEST_F1).
declare(strict_types=1);
date_default_timezone_set('America/La_Paz');
session_start();
define('ROOT', dirname(__DIR__));
require ROOT . '/config/conexion.php';
require ROOT . '/models/SolicitudHorarioModel.php';
require ROOT . '/models/CitaModel.php';

$ok = 0; $fail = 0;
function check(string $n, bool $c): void { global $ok, $fail; echo ($c ? "  [OK]   " : "  [FALLO] ") . $n . "\n"; $c ? $ok++ : $fail++; }

$db = conexion::conectar();
$max = fn(string $t) => (int)$db->query("SELECT COALESCE(MAX(id),0) FROM $t")->fetchColumn();
$base = ['solicitud_horario'=>$max('solicitud_horario'), 'notificacion'=>$max('notificacion'), 'notificacion_admin'=>$max('notificacion_admin')];
try {
    // médico con horario lunes y paciente existente
    $med = (int)$db->query("SELECT medico_id FROM horario_medico WHERE dia_semana=1 LIMIT 1")->fetchColumn();
    $pac = (int)$db->query("SELECT usuario_id FROM paciente LIMIT 1")->fetchColumn();
    $adm = (int)$db->query("SELECT u.id FROM usuario u JOIN rol r ON r.id=u.rol_id WHERE r.nombre='administrador' LIMIT 1")->fetchColumn();
    if (!$med || !$pac || !$adm) throw new RuntimeException('Faltan datos base (médico/paciente/admin).');

    // próximo lunes y martes (> 3 días para cumplir anticipación)
    $lunes = date('Y-m-d', strtotime('next monday +7 days'));
    $otro  = date('Y-m-d', strtotime($lunes . ' +7 days'));
    $horaLunes = substr((string)$db->query("SELECT hora_inicio FROM horario_medico WHERE medico_id=$med AND dia_semana=1 LIMIT 1")->fetchColumn(), 0, 5);

    // cita existente ese día (debe conservarse)
    $db->exec("INSERT INTO cita (paciente_id, medico_id, estado_cita_id, fecha, hora, motivo)
               VALUES ($pac, $med, (SELECT id FROM estado_cita WHERE nombre='pendiente'), '$lunes', '$horaLunes:00', 'TEST_F1')");
    $citaId = (int)$db->lastInsertId();
    $horariosAntes = $db->query("SELECT COUNT(*) FROM horario_medico WHERE medico_id=$med")->fetchColumn();

    echo "1) Solicitud pendiente\n";
    $e = SolicitudHorarioModel::crear($med, ['tipo'=>'ausencia','categoria'=>'personal','detalle'=>'prueba automatica','fecha_inicio'=>$lunes,'fecha_fin'=>$lunes,'urgente'=>'1']);
    check('crear() sin error', $e === null);
    check('pendiente NO bloquea la fecha', !SolicitudHorarioModel::enAusencia($med, $lunes));
    check('duplicada solapada es rechazada', SolicitudHorarioModel::crear($med, ['tipo'=>'ausencia','categoria'=>'personal','detalle'=>'prueba automatica','fecha_inicio'=>$lunes,'fecha_fin'=>$lunes,'urgente'=>'1']) !== null);
    $solId = (int)$db->query("SELECT MAX(id) FROM solicitud_horario WHERE medico_id=$med")->fetchColumn();

    echo "2) Rechazo\n";
    check('rechazar sin motivo falla', SolicitudHorarioModel::resolver($solId, $adm, false, '') !== null);
    check('rechazar con motivo funciona', SolicitudHorarioModel::resolver($solId, $adm, false, 'Sin cobertura ese día') === null);
    check('rechazada NO bloquea la fecha', !SolicitudHorarioModel::enAusencia($med, $lunes));

    echo "3) Aprobación\n";
    SolicitudHorarioModel::crear($med, ['tipo'=>'ausencia','categoria'=>'personal','detalle'=>'prueba automatica','fecha_inicio'=>$lunes,'fecha_fin'=>$lunes,'urgente'=>'1']);
    $solId = (int)$db->query("SELECT MAX(id) FROM solicitud_horario WHERE medico_id=$med")->fetchColumn();
    check('aprobar funciona', SolicitudHorarioModel::resolver($solId, $adm, true, '') === null);
    check('médico AUSENTE en la fecha aprobada', SolicitudHorarioModel::enAusencia($med, $lunes));
    check('NO ausente en otra fecha', !SolicitudHorarioModel::enAusencia($med, $otro));
    check('atiendeEn() = false en fecha ausente', !MedicoModel::atiendeEn($med, $lunes, $horaLunes));
    check('atiendeEn() = true en otra semana', MedicoModel::atiendeEn($med, $otro, $horaLunes));
    check('fechasAusente() solo trae esa fecha', array_keys(SolicitudHorarioModel::fechasAusente($med, $lunes, $otro)) === [$lunes]);
    check('horario_medico intacto', $db->query("SELECT COUNT(*) FROM horario_medico WHERE medico_id=$med")->fetchColumn() == $horariosAntes);

    echo "4) Citas existentes y nuevas reservas\n";
    check('la cita existente sigue ahí y no cancelada', (bool)$db->query("SELECT 1 FROM cita c JOIN estado_cita e ON e.id=c.estado_cita_id WHERE c.id=$citaId AND e.nombre='pendiente'")->fetchColumn());
    check('citasAfectadas() la lista', in_array($citaId, array_map('intval', array_column(SolicitudHorarioModel::citasAfectadas($med, $lunes, $lunes), 'id')), true));
    $h2 = date('H:i', strtotime($horaLunes . ' +30 minutes'));
    check('agendar() rechaza médico ausente', CitaModel::agendar($pac, $med, $lunes, $h2 . ':00', 'x') === false && CitaModel::$ultimoResultado === 'medico_ausente');
    check('ya resuelta: no se puede resolver de nuevo', SolicitudHorarioModel::resolver($solId, $adm, true, '') !== null);
} catch (Throwable $e) {
    $fail++; echo "  [EXCEPCION] " . $e->getMessage() . "\n";
}
// Limpieza: borra solo lo creado por esta prueba (el registro de auditoría queda, como en cualquier operación)
$db->exec("DELETE FROM notificacion WHERE id > {$base['notificacion']}");
$db->exec("DELETE FROM notificacion_admin WHERE id > {$base['notificacion_admin']}");
$db->exec("DELETE FROM cita WHERE motivo = 'TEST_F1'");
$db->exec("DELETE FROM solicitud_horario WHERE id > {$base['solicitud_horario']}");
echo "\nResultado: $ok OK, $fail fallos\n";
exit($fail ? 1 : 0);
