<?php
// Barra lateral del administrador. Variables esperadas: $userData, $fotoActual, $seccion.
$seccion = $seccion ?? 'usuarios';

// Respuestas de médicos sin leer (aceptar / rechazar reasignaciones)
$notifAdminSinLeer = 0;
try {
    if (!class_exists('NotificacionAdminModel')) {
        require_once __DIR__ . '/../../../models/NotificacionAdminModel.php';
    }
    $notifAdminSinLeer = NotificacionAdminModel::contarNoLeidas();
} catch (Throwable $e) {
    $notifAdminSinLeer = 0;
}
$enlaces = [
    'usuarios'       => ['index',             'bi-people-fill',      'Usuarios'],
    'solicitudes'    => ['solicitudesHorario','bi-calendar2-week',   'Solicitudes horario'],
    'reasignar'      => ['reasignar',         'bi-arrow-left-right', 'Reasignar citas'],
    'auditoria'      => ['auditoria',         'bi-shield-check',     'Auditoría'],
    'procedimientos' => ['procedimientos',    'bi-database',         'Procedimientos y Triggers'],
    'optimizacion'   => ['optimizacion',      'bi-speedometer2',     'Optimización'],
];
?>
<div class="sidebar p-4">
    <div class="d-flex align-items-center gap-3 mb-5">
        <span class="fs-2">⚛️</span>
        <h4 class="mb-0 fw-bold">SMARTCARE CNS</h4>
    </div>
    <div class="text-center mb-5">
        <img src="<?= htmlspecialchars($fotoActual) ?>"
             class="rounded-circle border border-light shadow-sm mb-3" width="90">
        <h6 class="mb-1"><?= htmlspecialchars($userData['nombre'] . ' ' . $userData['apellido']) ?></h6>
        <small class="text-light opacity-75">Administrador</small>
    </div>
    <?php foreach ($enlaces as $clave => [$accion, $icono, $texto]): ?>
        <a href="index.php?controller=admin&action=<?= $accion ?>"
           class="<?= $seccion === $clave ? 'active' : '' ?>">
            <i class="bi <?= $icono ?>"></i> <?= $texto ?>
            <?php if ($clave === 'reasignar' && $notifAdminSinLeer > 0): ?>
                <span class="badge rounded-pill bg-danger ms-1"><?= (int)$notifAdminSinLeer ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
    <a href="index.php?controller=auth&action=logout" class="mt-auto text-danger">
        <i class="bi bi-box-arrow-left"></i> Cerrar sesión
    </a>
</div>
