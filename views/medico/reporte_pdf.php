<?php
header("Content-Type: text/html; charset=UTF-8");

if (!isset($historiales, $estadisticas)) {
    http_response_code(403);
    exit('Acceso no permitido.');
}
require_once __DIR__ . '/../components/reporte_utils.php';

$fechaDesde      = $fechaDesde      ?? '';
$fechaHasta      = $fechaHasta      ?? '';
$pacienteId      = $pacienteId      ?? null;
$tipoSangre      = $tipoSangre      ?? '';
$compatibles     = $compatibles     ?? false;
$donantes        = $donantes        ?? [];
$tratamientos    = $tratamientos    ?? ['activo' => 0, 'completado' => 0, 'suspendido' => 0, 'vencidos' => 0];
$porDia          = $porDia          ?? array_fill(0, 7, 0);
$conteoSangre    = $conteoSangre    ?? [];
$periodoAnt      = $periodoAnt      ?? null;
$estadisticasAnt = $estadisticasAnt ?? null;

$totalCitas   = rep_total_citas($estadisticas);
$pacUnicos    = (int)($estadisticas['pacientes_unicos'] ?? 0);
$antTotal     = $estadisticasAnt ? rep_total_citas($estadisticasAnt) : null;
$antPacientes = $estadisticasAnt ? (int)($estadisticasAnt['pacientes_unicos'] ?? 0) : null;
$ant = function (string $estado) use ($estadisticasAnt) {
    return $estadisticasAnt ? rep_estado($estadisticasAnt, $estado) : null;
};

$tarjetas = [
    ['Total de citas', $totalCitas,                           '#0b6b57', false, $antTotal,            null],
    ['Completadas',    rep_estado($estadisticas,'completada'), '#198754', true,  $ant('completada'),   true],
    ['Confirmadas',    rep_estado($estadisticas,'confirmada'), '#0d6efd', true,  $ant('confirmada'),   null],
    ['Pendientes',     rep_estado($estadisticas,'pendiente'),  '#d97706', true,  $ant('pendiente'),    null],
    ['Canceladas',     rep_estado($estadisticas,'cancelada'),  '#dc3545', true,  $ant('cancelada'),    false],
    ['Pacientes únicos', $pacUnicos,                          '#6f42c1', false, $antPacientes,        true],
];

$itemsEstado = rep_items_estado($estadisticas);
$itemsDiag   = rep_items_diagnosticos($historiales, 4);
$itemsTrat   = rep_items_tratamientos($tratamientos);
$totalDiag   = array_sum(array_column($itemsDiag, 'valor'));
$totalTrat   = array_sum(array_column($itemsTrat, 'valor'));

$itemsSangre = [];
foreach ($conteoSangre as $tipo => $n) {
    $esTipo = $tipo !== 'Sin registrar';
    $itemsSangre[] = [
        'label'  => $tipo,
        'valor'  => $n,
        'color'  => $esTipo ? rep_color_sangre($tipo) : '#94a3b8',
        'activo' => $esTipo && $tipoSangre === $tipo,
    ];
}
$totalPac     = array_sum($conteoSangre);
$sinRegistrar = (int)($conteoSangre['Sin registrar'] ?? 0);

$etiquetasDia = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
$nombresDia   = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
$maxDia       = max($porDia);
$diaTop       = $maxDia > 0 ? array_search($maxDia, $porDia, true) : null;

if ($fechaDesde && $fechaHasta)      $periodoTxt = rep_fecha($fechaDesde) . '  al  ' . rep_fecha($fechaHasta);
elseif ($fechaDesde)                 $periodoTxt = 'Desde el ' . rep_fecha($fechaDesde);
elseif ($fechaHasta)                 $periodoTxt = 'Hasta el ' . rep_fecha($fechaHasta);
else                                 $periodoTxt = 'Todo el historial';

if (!empty($pacienteId) && !empty($historiales)) {
    $pacienteTxt = trim(($historiales[0]['nombre'] ?? '') . ' ' . ($historiales[0]['apellido'] ?? ''))
                 . ' (CI ' . ($historiales[0]['ci'] ?? '') . ')';
} elseif (!empty($pacienteId)) {
    $pacienteTxt = 'Paciente seleccionado';
} else {
    $pacienteTxt = 'Todos los pacientes';
}

$sangreTxt = $tipoSangre !== '' ? $tipoSangre . ($compatibles ? ' (con compatibles)' : '') : 'Todos los tipos';

$nExactos     = count(array_filter($donantes, fn($d) => $d['exacto']));
$nCompatibles = count($donantes) - $nExactos;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte Clínico</title>
<link rel="stylesheet" href="../assets/css/reporte_pdf.css">
<?= rep_estilos_graficos() ?>
<style>
.rg-ley{font-size:10.5px;min-width:0}
.rg-dona{width:130px;height:130px}
.chart-box{text-align:left}
.chart-box h3{text-align:center}
.chart-box .rg-vacio{padding:50px 0}
.chart-box .rg-nota{text-align:center;font-size:10px}
</style>
</head>
<body>

<div class="no-print"><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>

<div class="rep-header">
    <div class="brand">
        <img src="../assets/img/logo_cns.png" alt="CNS">
        <div>
            <div class="org">Caja Nacional de Salud</div>
            <div class="sys">SmartCare CNS</div>
        </div>
    </div>
    <div class="doc-title">
        <h1>Reporte Clínico</h1>
        <small>Generado el <?= date('d/m/Y H:i') ?></small>
    </div>
</div>

<div class="info-grid">
    <div><div class="k">Médico</div><div class="v"><?= $nombreMedico ?></div></div>
    <div><div class="k">Especialidad</div><div class="v"><?= $especialidad !== '' ? $especialidad : '—' ?></div></div>
    <div><div class="k">Periodo</div><div class="v"><?= htmlspecialchars($periodoTxt) ?></div></div>
    <div><div class="k">Paciente</div><div class="v"><?= htmlspecialchars($pacienteTxt) ?></div></div>
    <div><div class="k">Tipo de sangre</div><div class="v"><?= htmlspecialchars($sangreTxt) ?></div></div>
</div>

<h2 class="sec">Resumen del periodo</h2>
<div class="cards">
    <?php foreach ($tarjetas as [$label, $valor, $color, $conPct, $previo, $subeBueno]): ?>
    <div class="card" style="--c:<?= $color ?>;">
        <div class="n"><?= (int)$valor ?></div>
        <div class="l"><?= $label ?></div>
        <div class="p"><?= $conPct ? rep_pct($valor, $totalCitas) . ' del total' : '&nbsp;' ?></div>
        <div class="d"><?= rep_delta($valor, $previo, $subeBueno) ?></div>
    </div>
    <?php endforeach; ?>
</div>
<p class="nota">
    <?php if ($periodoAnt): ?>
        Comparado con el periodo anterior (<?= rep_fecha($periodoAnt[0]) ?> al <?= rep_fecha($periodoAnt[1]) ?>).
    <?php else: ?>
        Indica fechas Desde y Hasta en el reporte para ver la comparación con el periodo anterior.
    <?php endif; ?>
    Los porcentajes se calculan sobre el total de citas del periodo (<?= $totalCitas ?>).
</p>

<h2 class="sec">Gráficos</h2>
<div class="charts">
    <div class="chart-box">
        <h3>Citas por estado</h3>
        <?= rep_dona($itemsEstado, (string)$totalCitas, 'citas') ?>
    </div>
    <div class="chart-box">
        <h3>Diagnósticos frecuentes</h3>
        <?= rep_dona($itemsDiag, (string)$totalDiag, 'consultas') ?>
    </div>
    <div class="chart-box">
        <h3>Tratamientos</h3>
        <?= rep_dona($itemsTrat, (string)$totalTrat, 'tratamientos') ?>
        <?php if ($totalTrat > 0 && (int)$tratamientos['vencidos'] > 0): ?>
            <p class="rg-nota alerta"><?= (int)$tratamientos['vencidos'] ?> con control vencido</p>
        <?php endif; ?>
    </div>
</div>
<div class="charts" style="margin-top:14px;">
    <div class="chart-box">
        <h3>Carga por día de la semana</h3>
        <?= rep_barras($etiquetasDia, $porDia) ?>
        <?php if ($diaTop !== null): ?>
            <p class="rg-nota">Día más cargado: <?= $nombresDia[$diaTop] ?> (<?= $maxDia ?> citas)</p>
        <?php endif; ?>
    </div>
    <div class="chart-box">
        <h3>Pacientes por tipo de sangre</h3>
        <?= rep_dona($itemsSangre, (string)$totalPac, 'pacientes') ?>
        <?php if ($totalPac > 0 && $sinRegistrar > 0): ?>
            <p class="rg-nota alerta"><?= $sinRegistrar ?> de <?= $totalPac ?> sin tipo de sangre registrado</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($tipoSangre !== ''): ?>
<h2 class="sec">Pacientes con sangre <?= htmlspecialchars($tipoSangre) ?>
    <span class="count">(<?= $nExactos ?> con el mismo tipo<?= $compatibles ? ', ' . $nCompatibles . ' compatibles' : '' ?>)</span>
</h2>
<table class="data">
    <thead>
        <tr>
            <th>Paciente</th>
            <th>CI</th>
            <th class="c">Sangre</th>
            <th>Edad</th>
            <th>Teléfono</th>
            <th>Última visita</th>
            <th class="c">Citas</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!empty($donantes)): ?>
        <?php foreach ($donantes as $d): ?>
        <?php $edad = rep_edad($d['fecha_nac'] ?? null); ?>
        <tr>
            <td><strong><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></strong></td>
            <td class="muted"><?= htmlspecialchars($d['ci']) ?></td>
            <td class="c">
                <span class="badge sangre"><?= htmlspecialchars($d['tipo_sangre']) ?></span>
                <?php if (!$d['exacto']): ?><br><span class="muted">compatible</span><?php endif; ?>
            </td>
            <td><?= $edad !== null ? $edad . ' años' . ($edad < 18 ? ' (menor)' : '') : '—' ?></td>
            <td style="white-space:nowrap;"><?= !empty($d['telefono']) ? htmlspecialchars($d['telefono']) : '—' ?></td>
            <td><?= !empty($d['ultima_visita']) ? rep_fecha($d['ultima_visita']) : '—' ?></td>
            <td class="c"><?= (int)$d['total_citas'] ?></td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="7" class="vacio">Ningún paciente tiene registrado el tipo <?= htmlspecialchars($tipoSangre) ?>.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<p class="nota">Solo se incluyen pacientes con citas con este médico. Verificar la aptitud del donante antes de contactarlo.</p>
<?php endif; ?>

<h2 class="sec">Historiales clínicos <span class="count">(<?= count($historiales) ?> registros)</span></h2>

<table class="data">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Paciente</th>
            <th>CI</th>
            <th>Motivo</th>
            <th>Diagnóstico</th>
            <th class="c">Sangre</th>
            <th>Presión</th>
            <th>Peso / Talla</th>
            <th>Medicamentos</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!empty($historiales)): ?>
        <?php foreach ($historiales as $h): ?>
        <tr>
            <td style="white-space:nowrap;">
                <strong><?= rep_fecha($h['fecha'] ?? '') ?></strong><br>
                <span class="muted"><?= !empty($h['hora']) ? date('H:i', strtotime($h['hora'])) : '' ?></span>
            </td>
            <td><strong><?= htmlspecialchars(($h['nombre'] ?? '') . ' ' . ($h['apellido'] ?? '')) ?></strong></td>
            <td class="muted"><?= htmlspecialchars($h['ci'] ?? '') ?></td>
            <td><?= htmlspecialchars($h['motivo'] ?? '—') ?></td>
            <td>
                <?= htmlspecialchars($h['diagnostico'] ?? '') ?>
                <?php if (!empty($h['alergias'])): ?>
                    <br><span class="alerta">⚠ Alergias: <?= htmlspecialchars($h['alergias']) ?></span>
                <?php endif; ?>
            </td>
            <td class="c">
                <?php if (!empty($h['tipo_sangre'])): ?>
                    <span class="badge sangre"><?= htmlspecialchars($h['tipo_sangre']) ?></span>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= htmlspecialchars($h['presion_arterial'] ?? '—') ?></td>
            <td style="white-space:nowrap;">
                <?php
                    $pt = [];
                    if (!empty($h['peso']))  $pt[] = htmlspecialchars($h['peso'])  . ' kg';
                    if (!empty($h['talla'])) $pt[] = htmlspecialchars($h['talla']) . ' m';
                    echo $pt ? implode(' / ', $pt) : '—';
                ?>
            </td>
            <td><?= htmlspecialchars($h['medicamentos'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="9" class="vacio">No existen registros para los filtros aplicados.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<div class="firmas">
    <div class="firma">
        <?= $nombreMedico ?>
        <small>Firma y sello del médico</small>
    </div>
</div>

<div class="pie-doc">
    Documento generado por SmartCare CNS el <?= date('d/m/Y H:i:s') ?> · Información clínica confidencial
</div>

<script>
window.onload = function () { setTimeout(function () { window.print(); }, 300); };
</script>

</body>
</html>
