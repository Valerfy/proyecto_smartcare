<?php
// Prueba de integración FASE 2 (reasignación de citas). Requiere BD cns_sistema_v2 con la migración de la Fase 2.
// Uso:  php tests/test_fase2_reasignacion.php
// Los modelos abren su propia conexión, así que los datos se confirman y se BORRAN al final (citas marcadas TEST_F2).
declare(strict_types=1);
date_default_timezone_set('America/La_Paz');
session_start();
define('ROOT', dirname(__DIR__));
require ROOT . '/config/conexion.php';
require ROOT . '/models/SolicitudHorarioModel.php';
require ROOT . '/models/ReasignacionModel.php';

$ok = 0; $fail = 0;
function check(string $n, bool $c): void { global $ok, $fail; echo ($c ? "  [OK]    " : "  [FALLO] ") . $n . "\n"; $c ? $ok++ : $fail++; }

$db = conexion::conectar();
$max = fn(string $t) => (int)$db->query("SELECT COALESCE(MAX(id),0) FROM $t")->fetchColumn();
$base = ['solicitud_horario'=>$max('solicitud_horario'), 'notificacion'=>$max('notificacion'), 'notificacion_admin'=>$max('notificacion_admin')];
$estadoId = fn(string $n) => (int)$db->query("SELECT id FROM estado_cita WHERE nombre='$n'")->fetchColumn();
$citaDe = fn(int $id) => $db->query("SELECT * FROM cita WHERE id=$id")->fetch(PDO::FETCH_ASSOC);

try {
    $adm = (int)$db->query("SELECT u.id FROM usuario u JOIN rol r ON r.id=u.rol_id WHERE r.nombre='administrador' LIMIT 1")->fetchColumn();
    $pacs = $db->query("SELECT usuario_id FROM paciente LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
    if (!$adm || count($pacs) < 2) throw new RuntimeException('Faltan administrador o pacientes.');

    // Médico origen con bloque el lunes y al menos 3 colegas de su especialidad que atiendan a esa hora
    $lunes = date('Y-m-d', strtotime('next monday +21 days'));
    $origen = 0; $hora = ''; $cands = [];
    foreach ($db->query("SELECT DISTINCT medico_id FROM horario_medico WHERE dia_semana=1")->fetchAll(PDO::FETCH_COLUMN) as $m) {
        $h = substr((string)$db->query("SELECT hora_inicio FROM horario_medico WHERE medico_id=$m AND dia_semana=1 LIMIT 1")->fetchColumn(), 0, 5);
        $esp = (int)$db->query("SELECT especialidad_id FROM medico WHERE usuario_id=$m")->fetchColumn();
        $col = [];
        foreach ($db->query("SELECT usuario_id FROM medico WHERE especialidad_id=$esp AND usuario_id<>$m AND disponible=1")->fetchAll(PDO::FETCH_COLUMN) as $c)
            if (MedicoModel::atiendeEn((int)$c, $lunes, $h)) $col[] = (int)$c;
        if (count($col) >= 3) { $origen = (int)$m; $hora = $h; $cands = $col; $espOrigen = $esp; break; }
    }
    if (!$origen) throw new RuntimeException('No hay un médico con 3 colegas de su especialidad disponibles el lunes.');
    [$c1, $c2, $c3] = $cands;
    $otraEsp = (int)$db->query("SELECT usuario_id FROM medico WHERE especialidad_id<>$espOrigen LIMIT 1")->fetchColumn();

    $ins = $db->prepare("INSERT INTO cita (paciente_id, medico_id, estado_cita_id, fecha, hora, motivo) VALUES (?,?,?,?,?, 'TEST_F2')");
    $ins->execute([$pacs[0], $origen, $estadoId('pendiente'), $lunes, "$hora:00"]);
    $cita = (int)$db->lastInsertId();
    $motivoOriginal = 'TEST_F2';

    echo "A) Ausencia aprobada y recuperación automática\n";
    $e = SolicitudHorarioModel::crear($origen, ['tipo'=>'ausencia','categoria'=>'personal','detalle'=>'prueba automatica f2','fecha_inicio'=>$lunes,'fecha_fin'=>$lunes,'urgente'=>'1']);
    check('crear ausencia', $e === null);
    $aus = (int)$db->query("SELECT MAX(id) FROM solicitud_horario WHERE medico_id=$origen")->fetchColumn();
    check('aprobar ausencia', SolicitudHorarioModel::resolver($aus, $adm, true, '') === null);
    $ausRow = ReasignacionModel::ausenciaPorId($aus);
    check('1. ausenciaPorId recupera médico, especialidad y fechas', $ausRow && (int)$ausRow['medico_id'] === $origen && $ausRow['fecha_inicio'] === $lunes);
    $citas = ReasignacionModel::citasDeAusencia($ausRow);
    $mia = array_values(array_filter($citas, fn($c) => (int)$c['id'] === $cita))[0] ?? null;
    check('1. la cita de la ausencia aparece, en estado pendiente_envio', $mia && $mia['proceso'] === 'pendiente_envio');

    echo "B) Candidatos\n";
    $lista = array_map(fn($m) => (int)$m['medico_id'], ReasignacionModel::candidatos($cita));
    check('2. todos son de la misma especialidad', $lista && !array_filter($lista, fn($id) => (int)$db->query("SELECT especialidad_id FROM medico WHERE usuario_id=$id")->fetchColumn() !== $espOrigen));
    check('2. no incluye otras especialidades ni al médico ausente', !in_array($otraEsp, $lista, true) && !in_array($origen, $lista, true));
    $ins->execute([$pacs[1], $c1, $estadoId('pendiente'), $lunes, "$hora:00"]);   // conflicto para c1
    check('3. c1 con otra cita a esa hora queda excluido', !in_array($c1, array_map(fn($m) => (int)$m['medico_id'], ReasignacionModel::candidatos($cita)), true));

    echo "C) Envío\n";
    [$o, $m] = ReasignacionModel::enviar($cita, $otraEsp, $adm, $aus);
    check('rechaza médico de otra especialidad', !$o);
    [$o, $m] = ReasignacionModel::enviar($cita, $c1, $adm, $aus);
    check('rechaza médico con conflicto (revalidación en servidor)', !$o);
    [$o, $m] = ReasignacionModel::enviar($cita, $c2, $adm, $aus);
    check('4. envío a c2 correcto', $o);
    [$o2] = ReasignacionModel::enviar($cita, $c3, $adm, $aus);
    check('no permite una segunda solicitud activa para la misma cita', !$o2);
    check('la cita sigue con el médico original (no se confirma antes de aceptar)', (int)$citaDe($cita)['medico_id'] === $origen);
    $pend = ReasignacionModel::pendientesDeMedico($c2);
    check('5. c2 ve la solicitud en «Citas por aceptar»', count(array_filter($pend, fn($p) => (int)$p['cita_id'] === $cita)) === 1);
    check('5. contador del menú de c2 = al menos 1', ReasignacionModel::contarPendientes($c2) >= 1);
    $rid = (int)$pend[array_keys(array_filter($pend, fn($p) => (int)$p['cita_id'] === $cita))[0]]['reasignacion_id'];

    echo "D) Rechazo\n";
    check('13. otro médico NO puede aceptar la solicitud de c2', !ReasignacionModel::aceptar($rid, $c3)[0]);
    check('13. otro médico NO puede rechazar la solicitud de c2', !ReasignacionModel::rechazar($rid, $c3, 'intento ajeno valido')[0]);
    check('rechazo sin justificación es denegado', !ReasignacionModel::rechazar($rid, $c2, '  ')[0]);
    check('rechazo con justificación corta es denegado', !ReasignacionModel::rechazar($rid, $c2, 'no')[0]);
    check('7. rechazo con justificación', ReasignacionModel::rechazar($rid, $c2, 'Tengo cirugía programada a esa hora')[0]);
    $resp = array_values(array_filter(ReasignacionModel::respuestasAdmin(100), fn($r) => (int)$r['reasignacion_id'] === $rid))[0] ?? null;
    check('8. administración ve rechazo y justificación', $resp && $resp['estado'] === 'rechazada' && str_contains((string)$resp['justificacion'], 'cirugía'));
    $cr = $citaDe($cita);
    check('la cita NO se canceló ni se movió tras el rechazo', (int)$cr['medico_id'] === $origen && (int)$cr['estado_cita_id'] === $estadoId('pendiente'));
    $mia = array_values(array_filter(ReasignacionModel::citasDeAusencia($ausRow), fn($c) => (int)$c['id'] === $cita))[0];
    check('estado del proceso = pendiente_nuevo_reemplazo', $mia['proceso'] === 'pendiente_nuevo_reemplazo');
    check('9. c2 sigue o no como candidato (puede elegirse otro): lista no vacía', count($mia['candidatos']) > 0);

    echo "E) Segundo reemplazo y aceptación\n";
    [$o] = ReasignacionModel::enviar($cita, $c3, $adm, $aus);
    check('9. envío a c3', $o);
    $rid3 = (int)$db->query("SELECT id FROM reasignacion_cita WHERE cita_id=$cita AND activa=1")->fetchColumn();
    check('10. c3 acepta', ReasignacionModel::aceptar($rid3, $c3)[0]);
    $ca = $citaDe($cita);
    check('10. la cita pasó a c3', (int)$ca['medico_id'] === $c3);
    check('12. conserva fecha, hora, paciente, motivo y estado', $ca['fecha'] === $lunes && substr($ca['hora'], 0, 5) === $hora && (int)$ca['paciente_id'] === (int)$pacs[0] && $ca['motivo'] === $motivoOriginal && (int)$ca['estado_cita_id'] === $estadoId('pendiente'));
    check('11. no hay citas duplicadas (1 sola fila de esa cita/paciente/fecha/hora)', (int)$db->query("SELECT COUNT(*) FROM cita WHERE paciente_id={$pacs[0]} AND fecha='$lunes' AND hora='$hora:00'")->fetchColumn() === 1);
    check('6. aparece en el calendario de c3', count(array_filter(CitaModel::citasMesMedico($c3, (int)date('Y', strtotime($lunes)), (int)date('n', strtotime($lunes))), fn($c) => (int)$c['id'] === $cita)) === 1);
    check('historial conserva 2 intentos (rechazada + aceptada)', (int)$db->query("SELECT COUNT(*) FROM reasignacion_cita WHERE cita_id=$cita")->fetchColumn() === 2);
    check('no se puede aceptar dos veces', !ReasignacionModel::aceptar($rid3, $c3)[0]);

    echo "F) Cita que cambia antes de aceptar\n";
    $dia2 = date('Y-m-d', strtotime($lunes . ' +7 days'));
    if (MedicoModel::atiendeEn($c2, $dia2, $hora) && MedicoModel::atiendeEn($origen, $dia2, $hora)) {
        $ins->execute([$pacs[0], $origen, $estadoId('pendiente'), $dia2, "$hora:00"]);
        $cita2 = (int)$db->lastInsertId();
        [$o] = ReasignacionModel::enviar($cita2, $c2, $adm, null);
        check('envío manual (sin ausencia) correcto', $o);
        $db->exec("UPDATE cita SET estado_cita_id=" . $estadoId('cancelada') . " WHERE id=$cita2");
        $rid4 = (int)$db->query("SELECT id FROM reasignacion_cita WHERE cita_id=$cita2 AND activa=1")->fetchColumn();
        [$o, $m] = ReasignacionModel::aceptar($rid4, $c2);
        check('aceptar una cita ya cancelada falla y anula la solicitud, sin mover la cita', !$o && (int)$citaDe($cita2)['medico_id'] === $origen
            && $db->query("SELECT estado FROM reasignacion_cita WHERE id=$rid4")->fetchColumn() === 'cancelada');
    } else { echo "  [OMITIDO] la semana siguiente no es hábil para estos médicos\n"; }

    $c = $db->query("SELECT COUNT(*) FROM cita c JOIN estado_cita e ON e.id=c.estado_cita_id WHERE c.motivo='TEST_F2' AND c.medico_id=$origen AND e.nombre='completada'")->fetchColumn();
    check('no se tocaron citas atendidas', (int)$c === 0);
    echo "  (Permisos por rol HTTP: AdminController y MedicoController llaman a requireAuth('admin'/'medico'); verificar con sesión real.)\n";
} catch (Throwable $e) {
    $fail++; echo "  [EXCEPCION] " . $e->getMessage() . "\n";
}
// Limpieza solo de lo creado por la prueba
$db->exec("DELETE FROM reasignacion_cita WHERE cita_id IN (SELECT id FROM cita WHERE motivo='TEST_F2')");
$db->exec("DELETE FROM notificacion WHERE id > {$base['notificacion']}");
$db->exec("DELETE FROM notificacion_admin WHERE id > {$base['notificacion_admin']}");
$db->exec("DELETE FROM cita WHERE motivo='TEST_F2'");
$db->exec("DELETE FROM solicitud_horario WHERE id > {$base['solicitud_horario']}");
echo "\nResultado: $ok OK, $fail fallos\n";
exit($fail ? 1 : 0);
