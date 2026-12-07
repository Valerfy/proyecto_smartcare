<?php
$nombre        = $_SESSION['nombre'] ?? 'Doctor';
$apellido      = $_SESSION['apellido'] ?? '';
$fotoSidebar   = $foto ?? '../assets/img/logo_cns.png';
$especialidad  = $medico['especialidad'] ?? 'Médico';
$horario       = $medico['horario'] ?? '';
$accionActual  = $_GET['action'] ?? 'index';

// Citas por aceptar (reasignadas) que esperan respuesta del médico (contador del menú)
$pendReasignadas = 0;
try {
    if (!class_exists('ReasignacionModel')) {
        require_once __DIR__ . '/../../../models/ReasignacionModel.php';
    }
    $idMedicoMenu = (int)($medico['medico_id'] ?? $_SESSION['usuario_id'] ?? 0);
    if ($idMedicoMenu > 0) {
        $pendReasignadas = ReasignacionModel::contarPendientes($idMedicoMenu);
    }
} catch (Throwable $e) {
    $pendReasignadas = 0;
}
$activo = function (array $acciones) use ($accionActual): string {
    return in_array($accionActual, $acciones, true) ? ' active' : '';
};
?>

<nav class="sidebar d-flex flex-column" id="sidebar">

    <div class="px-3 pt-3"><a class="sb-brand" href="index.php?controller=medico&action=index"><img src="../assets/img/logo_cns.png" alt="Logo CNS"><span><b>SMARTCARE CNS</b><small>Caja Nacional de Salud</small></span></a></div>
    <div class="perfil text-center p-3">

        <div class="foto-container">
            <img src="<?= htmlspecialchars($fotoSidebar) ?>"
                 alt="Foto médico"
                 class="foto-medico">
        </div>

        <h5 class="mt-3 fw-bold text-white">
            Dr(a). <?= htmlspecialchars($nombre . ' ' . $apellido) ?>
        </h5>

        <span class="badge bg-success px-3 py-2 mb-2">
            <?= htmlspecialchars($especialidad) ?>
        </span>

        <?php if (!empty($horario)): ?>
            <p class="small text-light mb-0">
                <i class="bi bi-clock-history"></i>
                <?= htmlspecialchars($horario) ?>
            </p>
        <?php endif; ?>

    </div>

    <ul class="nav flex-column px-2 flex-grow-1">

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['index']) ?>" href="index.php?controller=medico&action=index">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['citasPendientes', 'responderReasignacion']) ?>"
               href="index.php?controller=medico&action=citasPendientes">
                <i class="bi bi-arrow-left-right"></i>
                <span>Citas por aceptar</span>
                <?php if ($pendReasignadas > 0): ?>
                    <span class="badge rounded-pill bg-danger ms-auto"><?= (int)$pendReasignadas ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['horarios']) ?>" href="index.php?controller=medico&action=horarios">
                <i class="bi bi-clock-history"></i>
                <span>Mis Horarios</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['misPacientes']) ?>" href="index.php?controller=medico&action=misPacientes">
                <i class="bi bi-people-fill"></i>
                <span>Mis Pacientes</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['registroSemanal', 'historial']) ?>" href="index.php?controller=medico&action=registroSemanal">
                <i class="bi bi-calendar-week"></i>
                <span>Registro Semanal</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['reportes']) ?>" href="index.php?controller=medico&action=reportes">
                <i class="bi bi-bar-chart-fill"></i>
                <span>Reportes</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link menu-link<?= $activo(['perfil']) ?>" href="index.php?controller=medico&action=perfil">
                <i class="bi bi-person-circle"></i>
                <span>Mi Perfil</span>
            </a>
        </li>

    </ul>

    <div class="logout-container p-2 mt-auto">
        <a class="nav-link logout-btn"
           href="index.php?controller=auth&action=logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>

</nav>