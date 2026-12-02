<?php
// Vista pública de la ficha (se llega escaneando el QR). Variables: $cita, $paciente, $medico,
// $numero_ficha, $esHoy, $puedeConfirmar, $id.
$colores = ['pendiente' => '#f59e0b', 'confirmada' => '#0d6efd', 'completada' => '#198754', 'cancelada' => '#dc3545'];
$colorEstado = $colores[$cita['estado']] ?? '#6c757d';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de Atención #<?= $numero_ficha ?></title>
    <link rel="stylesheet" href="../assets/css/styles_helper.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body>

<div class="ficha">
    <div class="ficha-header">
        <h2>FICHA DE ATENCIÓN</h2>
    </div>
    <div class="ficha-body">
        <div class="info">
            <span class="label">Ficha Número:</span>
            <strong style="font-size: 32px;"><?= $numero_ficha ?></strong>
        </div>
        <div class="info">
            <span class="label">Paciente</span>
            <?= htmlspecialchars($paciente) ?>
        </div>
        <div class="info">
            <span class="label">Fecha de Atención</span>
            <?= date('d/m/Y', strtotime($cita['fecha'])) ?> <?= substr($cita['hora'], 0, 5) ?>
        </div>
        <div class="info">
            <span class="label">Módulo de Atención</span>
            Consultorio — <?= htmlspecialchars($medico) ?>
        </div>
        <div class="info">
            <span class="label">Motivo</span>
            <?= htmlspecialchars($cita['motivo'] ?: 'Consulta general') ?>
        </div>
        <div class="info">
            <span class="label">Estado</span>
            <strong style="color:<?= $colorEstado ?>;text-transform:capitalize"><?= htmlspecialchars($cita['estado']) ?></strong>
            <?php if (!$esHoy): ?><br><small>Esta ficha no es de hoy.</small><?php endif; ?>
        </div>
    </div>
    <div class="ficha-footer">La Paz, Bolivia</div>
</div>

<?php if ($puedeConfirmar): ?>
<div class="btn-acciones">
    <a class="btn btn-print"
       href="index.php?controller=helper&action=cambiarEstado&id=<?= (int)$id ?>&estado=confirmada&fecha=<?= htmlspecialchars($cita['fecha']) ?>">
       Confirmar llegada
    </a>
</div>
<?php endif; ?>

</body>
</html>
