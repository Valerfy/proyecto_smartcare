<?php
// Prueba de integración FASE 3 (Historial del paciente + Registro semanal). Requiere la BD cns_sistema_v2.
// Uso:  php tests/test_fase3_medico.php
// Crea datos marcados «TEST_F3» (citas, historiales, recetas, tratamientos, seguimiento, solicitud), compara contra los
// valores base ya existentes (por eso sirve con una BD con datos reales) y BORRA todo al final.
// No modifica ninguna fila preexistente.
declare(strict_types=1);
date_default_timezone_set('America/La_Paz');
session_start();
define('ROOT', dirname(__DIR__));
require ROOT . '/config/conexion.php';
require ROOT . '/models/RegistroMedicoModel.php';

$ok = 0; $fail = 0;
function check(string $n, bool $c, string $extra = ''): void {
    global $ok, $fail; echo ($c ? "  [OK]    " : "  [FALLO] ") . $n . (!$c && $extra !== '' ? "  -> $extra" : '') . "\n"; $c ? $ok++ : $fail++;
}

$db = conexion::conectar();
$ids = ['cita' => [], 'hist' => [], 'trat' => [], 'seg' => [], 'sol' => [], 'med' => []];
$estado = fn(string $n) => (int)$db->query("SELECT id FROM estado_cita WHERE nombre='$n'")->fetchColumn();
$cuenta = fn(string $t) => (int)$db->query("SELECT COUNT(*) FROM $t")->fetchColumn();

function nuevaCita(PDO $db, array &$ids, int $pac, int $med, string $fecha, string $hora, string $est, string $motivo): int {
    $db->prepare("INSERT INTO cita (paciente_id, medico_id, estado_cita_id, fecha, hora, motivo)
                  VALUES (:p,:m,(SELECT id FROM estado_cita WHERE nombre=:e),:f,:h,:mo)")
       ->execute([':p'=>$pac, ':m'=>$med, ':e'=>$est, ':f'=>$fecha, ':h'=>$hora, ':mo'=>'TEST_F3 ' . $motivo]);
    return $ids['cita'][] = (int)$db->lastInsertId();
}
function nuevoHistorial(PDO $db, array &$ids, int $cita, string $dx, ?string $obs, ?string $recetaTxt, array $meds): int {
    $db->prepare("INSERT INTO historial (cita_id, diagnostico, observacion, receta_texto, presion_sistolica, presion_diastolica, peso, talla)
                  VALUES (:c,:d,:o,:r,120,80,70.5,1.70)")->execute([':c'=>$cita, ':d'=>$dx, ':o'=>$obs, ':r'=>$recetaTxt]);
    $hid = $ids['hist'][] = (int)$db->lastInsertId();
    foreach ($meds as $m) {
        $db->prepare("INSERT INTO medicamento (nombre) VALUES (:n)")->execute([':n'=>$m]);
        $mid = (int)$db->lastInsertId(); $ids['med'][] = $mid;
        $db->prepare("INSERT INTO receta (historial_id, medicamento_id) VALUES (:h,:m)")->execute([':h'=>$hid, ':m'=>$mid]);
    }
    return $hid;
}

try {
    echo "== A. rangoSemana (sin BD)\n";
    $r = RegistroMedicoModel::rangoSemana('2026-12-06');   // domingo
    check('Domingo 06/12/2026 -> lunes 30/11, domingo 06/12', $r['desde'] === '2026-11-30' && $r['hasta'] === '2026-12-06');
    $r = RegistroMedicoModel::rangoSemana('2026-12-07');   // lunes
    check('Lunes 07/12/2026 abre la semana siguiente', $r['desde'] === '2026-12-07' && $r['hasta'] === '2026-12-13');
    check('anterior/siguiente a 7 días', $r['anterior'] === '2026-11-30' && $r['siguiente'] === '2026-12-14');
    $r = RegistroMedicoModel::rangoSemana('2024-02-29');
    check('Año bisiesto: 29/02/2024 (jueves) -> 26/02 al 03/03', $r['desde'] === '2024-02-26' && $r['hasta'] === '2024-03-03');
    $hoy = RegistroMedicoModel::rangoSemana(null);
    check('Sin parámetro = semana actual, sin aviso', $hoy['es_actual'] === true && $hoy['invalida'] === false);
    foreach (['2026-02-30', 'abc', '1999-01-01', '2026-13-01', "2026-12-06' OR 1=1", '2100-01-01'] as $mala) {
        $x = RegistroMedicoModel::rangoSemana($mala);
        check("Fecha inválida «{$mala}» -> semana actual + aviso", $x['desde'] === $hoy['desde'] && $x['invalida'] === true);
    }

    echo "== B. Datos de prueba\n";
    $meds = $db->query("SELECT usuario_id FROM medico ORDER BY usuario_id LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    if (count($meds) < 2) throw new RuntimeException('Se necesitan al menos 2 médicos.');
    [$A, $B] = [(int)$meds[0], (int)$meds[1]];
    $libres = $db->query("SELECT p.usuario_id FROM paciente p
                          WHERE NOT EXISTS (SELECT 1 FROM cita c WHERE c.paciente_id=p.usuario_id AND c.medico_id IN ($A,$B))
                          ORDER BY p.usuario_id LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
    if (count($libres) < 3) throw new RuntimeException('Se necesitan 3 pacientes sin citas con los médicos de prueba.');
    [$P1, $P2, $P3] = array_map('intval', $libres);

    $lunes = new DateTimeImmutable('today');  $lunes = $lunes->modify('-' . ((int)$lunes->format('N') - 1) . ' days');
    $prevL = $lunes->modify('-7 days');
    $d = fn(DateTimeImmutable $x, int $mas) => $x->modify("+$mas days")->format('Y-m-d');
    $semPrev = RegistroMedicoModel::rangoSemana($prevL->format('Y-m-d'));
    $semAct  = RegistroMedicoModel::rangoSemana($lunes->format('Y-m-d'));
    $base = [
        'prev' => RegistroMedicoModel::registroSemanal($A, $semPrev['desde'], $semPrev['hasta']),
        'act'  => RegistroMedicoModel::registroSemanal($A, $semAct['desde'],  $semAct['hasta']),
    ];
    $cnt0 = [$cuenta('cita'), $cuenta('historial'), $cuenta('receta'), $cuenta('tratamiento')];

    // Médico A, semana anterior
    $c1 = nuevaCita($db, $ids, $P1, $A, $d($prevL, 1), '03:10:00', 'completada', 'c1');
    $h1 = nuevoHistorial($db, $ids, $c1, 'TEST_F3 dx uno', 'TEST_F3 obs uno', null, ['TEST_F3 Paracetamol', 'TEST_F3 Ibuprofeno']);
    $c2 = nuevaCita($db, $ids, $P1, $A, $d($prevL, 6), '03:20:00', 'completada', 'c2 (domingo)');
    nuevoHistorial($db, $ids, $c2, 'TEST_F3 dx dos', null, 'TEST_F3 reposo 3 días', []);
    nuevaCita($db, $ids, $P2, $A, $d($prevL, 2), '03:30:00', 'cancelada', 'c3');
    nuevaCita($db, $ids, $P2, $A, $d($prevL, 3), '03:40:00', 'pendiente', 'c4');
    // Médico A, lunes de la semana actual (límite con el domingo anterior)
    $c5 = nuevaCita($db, $ids, $P2, $A, $d($lunes, 0), '03:50:00', 'completada', 'c5 (lunes)');
    nuevoHistorial($db, $ids, $c5, 'TEST_F3 dx actual', null, null, []);
    // Médico B con P1 y P3 (no deben verse desde A)
    $cb = nuevaCita($db, $ids, $P1, $B, $d($prevL, 1), '03:10:00', 'completada', 'ajena B');
    nuevoHistorial($db, $ids, $cb, 'TEST_F3 dx AJENO', 'TEST_F3 obs AJENA', null, []);
    nuevaCita($db, $ids, $P3, $B, $d($prevL, 2), '03:10:00', 'completada', 'ajena B-P3');

    // Tratamientos: uno ligado a c1 (fecha_inicio = hoy, distinta de la semana) y otro sin cita con fecha en la semana anterior
    $ins = $db->prepare("INSERT INTO tratamiento (paciente_id, medico_id, cita_id, descripcion, fecha_inicio, fecha_fin_prevista, proximo_control, estado)
                         VALUES (:p,:m,:c,:d,:fi,NULL,:pc,'activo')");
    $ins->execute([':p'=>$P1, ':m'=>$A, ':c'=>$c1, ':d'=>'TEST_F3 trat ligado', ':fi'=>date('Y-m-d'), ':pc'=>$d($prevL, 4)]);
    $t1 = $ids['trat'][] = (int)$db->lastInsertId();
    $ins->execute([':p'=>$P2, ':m'=>$A, ':c'=>null, ':d'=>'TEST_F3 trat sin cita', ':fi'=>$d($prevL, 1), ':pc'=>null]);
    $ids['trat'][] = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO seguimiento_tratamiento (tratamiento_id, medico_id, evolucion, nota, creado_en) VALUES (:t,:m,'mejora','TEST_F3 nota seg',:f)")
       ->execute([':t'=>$t1, ':m'=>$A, ':f'=>$d($prevL, 2) . ' 10:00:00']);
    $ids['seg'][] = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO solicitud_horario (medico_id, tipo, fecha_inicio, fecha_fin, categoria, detalle, creado_en) VALUES (:m,'ausencia',:a,:b,'TEST_F3','TEST_F3',:f)")
       ->execute([':m'=>$A, ':a'=>$d($prevL, 20), ':b'=>$d($prevL, 21), ':f'=>$d($prevL, 1) . ' 11:00:00']);
    $ids['sol'][] = (int)$db->lastInsertId();

    echo "== C. Historial del paciente (autorización y aislamiento)\n";
    check('A puede ver a P1 (tiene citas con él)', RegistroMedicoModel::historialDePaciente($A, $P1) !== null);
    check('A NO puede ver a P3 (solo tiene citas con B)', RegistroMedicoModel::historialDePaciente($A, $P3) === null);
    check('B NO puede ver a P2 (solo tiene citas con A)', RegistroMedicoModel::historialDePaciente($B, $P2) === null);
    check('medicoAtiendePaciente(A,P3) = false', RegistroMedicoModel::medicoAtiendePaciente($A, $P3) === false);
    foreach ([0, -5, 99999999] as $x) check("Paciente inexistente/inválido $x -> null", RegistroMedicoModel::historialDePaciente($A, $x) === null);
    check('Médico inválido (0) -> null', RegistroMedicoModel::historialDePaciente(0, $P1) === null);
    $h = RegistroMedicoModel::historialDePaciente($A, $P1);
    check('P1/A: 2 consultas (c1, c2) y ninguna de B', count($h['consultas']) === 2, (string)count($h['consultas']));
    check('P1/A: la consulta ajena de B no aparece en ningún apartado', strpos(json_encode($h, JSON_UNESCAPED_UNICODE), 'AJEN') === false);
    check('P1/A: diagnósticos presentes', in_array('TEST_F3 dx uno', array_column($h['consultas'], 'diagnostico'), true));
    check('P1/A: presión, peso y clasificación', $h['consultas'][1]['presion'] === '120/80' && $h['consultas'][1]['peso'] === '70.5' && $h['consultas'][1]['presion_etiqueta'] !== null);
    check('P1/A: medicamentos de c1 y receta de texto de c2', count($h['medicamentos']) === 2
        && in_array('TEST_F3 Paracetamol', $h['medicamentos'][1]['medicamentos'] ?? [], true) && ($h['medicamentos'][0]['receta'] ?? '') === 'TEST_F3 reposo 3 días');
    check('P1/A: 1 tratamiento con su seguimiento', count($h['tratamientos']) === 1 && count($h['tratamientos'][0]['seguimientos']) === 1);
    check('P1/A: observaciones = 1 de consulta + 1 de seguimiento', count($h['observaciones']) === 2);
    check('P1/A: atendidas = 2', $h['resumen']['atendidas'] === 2 && $h['resumen']['total_consultas'] === 2);
    check('Orden: la consulta más reciente primero', $h['consultas'][0]['cita_id'] === $c2);
    $hb = RegistroMedicoModel::historialDePaciente($B, $P1);
    check('B ve su propia consulta con P1, sin las de A', $hb !== null && count($hb['consultas']) === 1 && $hb['consultas'][0]['diagnostico'] === 'TEST_F3 dx AJENO');

    echo "== D. Registro semanal: semana anterior\n";
    $p = RegistroMedicoModel::registroSemanal($A, $semPrev['desde'], $semPrev['hasta']);
    $b = $base['prev'];
    check('Total +4', $p['citas']['total'] - $b['citas']['total'] === 4);
    check('Atendidas +2, pendientes +1, canceladas +1', $p['citas']['atendidas'] - $b['citas']['atendidas'] === 2
        && $p['citas']['pendientes'] - $b['citas']['pendientes'] === 1 && $p['citas']['canceladas'] - $b['citas']['canceladas'] === 1);
    check('Total = atendidas + pendientes + canceladas', $p['citas']['total'] === $p['citas']['atendidas'] + $p['citas']['pendientes'] + $p['citas']['canceladas']);
    check('Pacientes atendidos +1 (P1 atendido 2 veces se cuenta una)', $p['pacientes_atendidos'] - $b['pacientes_atendidos'] === 1);
    check('Atenciones +2', count($p['atenciones']) - count($b['atenciones']) === 2);
    $ci = array_column($p['atenciones'], 'cita_id');
    check('Sin atenciones duplicadas', count($ci) === count(array_unique($ci)));
    check('El domingo (c2) pertenece a esta semana', in_array($c2, $ci, true));
    check('El lunes siguiente (c5) NO pertenece a esta semana', !in_array($c5, $ci, true));
    check('Diagnósticos +2', count($p['diagnosticos']) - count($b['diagnosticos']) === 2);
    $dci = array_column($p['diagnosticos'], 'cita_id');
    check('Sin diagnósticos duplicados', count($dci) === count(array_unique($dci)));
    check('Medicamentos +2 filas (c1 con 2 fármacos, c2 con receta de texto)', count($p['medicamentos']) - count($b['medicamentos']) === 2);
    check('Tratamientos +2 (uno por cita de la semana, otro por fecha de inicio)', count($p['tratamientos']) - count($b['tratamientos']) === 2);
    check('Actividades: pendientes +1 (control vencido), realizadas +1 (seguimiento), otras +1 (solicitud)',
        count($p['actividades']['pendientes']) - count($b['actividades']['pendientes']) === 1
        && count($p['actividades']['realizadas']) - count($b['actividades']['realizadas']) === 1
        && count($p['actividades']['otras']) - count($b['actividades']['otras']) === 1);
    check('Observaciones +2 (consulta + seguimiento)', count($p['observaciones']) - count($b['observaciones']) === 2);
    check('Nada de B aparece en el registro de A', strpos(json_encode($p, JSON_UNESCAPED_UNICODE), 'AJEN') === false);

    echo "== E. Registro semanal: semana actual y conservación de históricos\n";
    $a = RegistroMedicoModel::registroSemanal($A, $semAct['desde'], $semAct['hasta']);
    $b = $base['act'];
    check('Semana actual: +1 cita, +1 atendida, +1 paciente (c5)', $a['citas']['total'] - $b['citas']['total'] === 1
        && $a['citas']['atendidas'] - $b['citas']['atendidas'] === 1 && $a['pacientes_atendidos'] - $b['pacientes_atendidos'] === 1);
    check('Semana actual: no incluye las citas de la semana anterior', !in_array($c1, array_column($a['atenciones'], 'cita_id'), true));
    $p2 = RegistroMedicoModel::registroSemanal($A, $semPrev['desde'], $semPrev['hasta']);
    check('Volver a la semana anterior devuelve exactamente lo mismo (no se sobrescribe nada)', $p2 === $p);
    $sw = array_column(RegistroMedicoModel::semanasConActividad($A), 'lunes');
    check('«Semanas con actividad» incluye la anterior y la actual', in_array($semPrev['desde'], $sw, true) && in_array($semAct['desde'], $sw, true));

    echo "== F. Integridad\n";
    check('Leer no crea ni borra filas (cita/historial/receta/tratamiento solo cambian por los datos de prueba)',
        $cuenta('cita') === $cnt0[0] + count($ids['cita']) && $cuenta('historial') === $cnt0[1] + count($ids['hist'])
        && $cuenta('tratamiento') === $cnt0[3] + count($ids['trat']));
    $dup = (int)$db->query("SELECT COUNT(*) FROM (SELECT cita_id FROM historial GROUP BY cita_id HAVING COUNT(*)>1) x")->fetchColumn();
    check('No hay citas con más de un historial', $dup === 0);
} catch (Throwable $e) {
    $fail++; echo "  [FALLO] Excepción: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
} finally {
    // Limpieza: solo lo creado por esta prueba
    $del = function (string $sql, array $v) use ($db) { foreach ($v as $i) $db->prepare($sql)->execute([$i]); };
    $del("DELETE FROM seguimiento_tratamiento WHERE id=?", $ids['seg']);
    $del("DELETE FROM tratamiento WHERE id=?", $ids['trat']);
    $del("DELETE FROM receta WHERE historial_id=?", $ids['hist']);
    $del("DELETE FROM historial WHERE id=?", $ids['hist']);
    $del("DELETE FROM cita WHERE id=?", $ids['cita']);
    $del("DELETE FROM medicamento WHERE id=?", $ids['med']);
    $del("DELETE FROM solicitud_horario WHERE id=?", $ids['sol']);
    echo "\n(datos de prueba eliminados)\n";
}
echo "\nRESULTADO: $ok correctas, $fail fallidas\n";
exit($fail ? 1 : 0);
