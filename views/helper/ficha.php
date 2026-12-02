<?php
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
        <h2>RESERVA GENERADA EXITOSAMENTE</h2>
    </div>
    <div class="ficha-body">
        <div class="info">
            <span class="label">Ficha Número:</span>
            <strong style="font-size: 32px;"><?= $numero_ficha ?></strong>
        </div>
        <div class="info">
            <span class="label">Fecha de Atención</span>
            <?= date('d/m/Y', strtotime($cita['fecha'])) ?> <?= substr($cita['hora'], 0, 5) ?>
        </div>
        <div class="info">
            <span class="label">Módulo de Atención</span>
            Consultorio — 
            <?= htmlspecialchars($cita['medico_nombre']  . ' ' . $cita['medico_apellido']) ?>
        </div>
        <div class="info">
            <span class="label">Motivo</span>
            <?= htmlspecialchars($cita['motivo'] ?: 'Consulta general') ?>
        </div>
<?php
        // El QR lleva un ENLACE: con cualquier lector del celular abre el escáner de recepción
        // y muestra la ficha. (El código "FICHA-0024" también va dentro del enlace.)
        $esquema  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $urlFicha = $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                  . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/index.php'
                  . '?controller=helper&action=verFicha&codigo=FICHA-' . $numero_ficha
          . '&t=' . self::tokenFicha((int)$id);
        ?>
        <div class="qr"><div id="qr-ficha" data-codigo="<?= htmlspecialchars($urlFicha) ?>"></div></div>
        <div class="paciente">
            <?= htmlspecialchars($cita['paciente_nombre'] . ' ' . $cita['paciente_apellido']) ?>
        </div>
    </div>
    <div class="ficha-footer">La Paz, Bolivia</div>
</div>

<div class="btn-acciones">
    <button onclick="window.print()" class="btn btn-print">Imprimir Ficha</button>
    <a href="index.php?controller=helper&action=index&tab=agenda" class="btn btn-back">← Regresar al Panel</a>
    <?php include __DIR__ . '/../components/volver.php'; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js"></script>
<script>
  new ZXing.BrowserQRCodeSvgWriter()
    .writeToDom('#qr-ficha', document.getElementById('qr-ficha').dataset.codigo, 220, 220);

</script>

</body>
</html>