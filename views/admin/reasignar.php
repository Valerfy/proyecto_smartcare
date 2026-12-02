<?php
// Reasignar citas (solo administrador).
// Variables: $userData, $fotoActual, $seccion, $medicos, $origenId, $desde, $hasta, $citas, $ok, $fallo
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reasignar citas - SMARTCARE CNS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles_adm.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body class="panel-admin">
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content flex-grow-1 p-4">
        <button class="sidebar-toggle mb-3 d-md-none" type="button" onclick="toggleSidebar()" aria-label="Abrir menu">
            <i class="bi bi-list"></i>
        </button>

        <?php $volverTema = 'oscuro'; include __DIR__ . '/../components/volver.php'; ?>

        <h2 class="fw-bold text-white mb-1">Reasignar citas de un médico</h2>
        <p class="texto-suave mb-4">
            Si un médico se enferma, sale de vacaciones o deja el hospital, aquí puedes pasar sus citas futuras a
            otro médico <strong>de la misma especialidad</strong> que atienda ese día y esa hora. La fecha y la hora no
            cambian y al paciente le llega una notificación. El médico nuevo debe <strong>aceptar</strong> la cita desde su panel.
        </p>

        <?php if (!empty($notificaciones)):
            $sinLeer = count(array_filter($notificaciones, function ($n) { return !(int)$n['leida']; }));
            $iconoTipo = ['exito' => 'bi-check-circle-fill text-success', 'advertencia' => 'bi-exclamation-triangle-fill text-warning',
                          'peligro' => 'bi-x-circle-fill text-danger', 'info' => 'bi-info-circle-fill text-info'];
        ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bell me-2"></i>Respuestas de los médicos
                    <?php if ($sinLeer): ?><span class="badge rounded-pill bg-danger ms-1"><?= $sinLeer ?> nueva(s)</span><?php endif; ?>
                </span>
                <?php if ($sinLeer): ?>
                <form method="POST" action="index.php?controller=admin&action=marcarNotificaciones" class="m-0">
                    <button type="submit" class="btn btn-sm btn-outline-light"><i class="bi bi-check2-all"></i> Marcar como leídas</button>
                </form>
                <?php endif; ?>
            </div>
            <div class="card-body pt-3 text-light">
                <?php foreach ($notificaciones as $n): ?>
                    <div class="d-flex gap-3 py-2 border-bottom border-secondary <?= (int)$n['leida'] ? 'opacity-75' : '' ?>">
                        <i class="bi <?= $iconoTipo[$n['tipo']] ?? $iconoTipo['info'] ?> fs-5"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold text-white">
                                <?= $h($n['titulo']) ?>
                                <?php if (!(int)$n['leida']): ?><span class="badge bg-danger ms-1">Nueva</span><?php endif; ?>
                            </div>
                            <div class="small" style="color:#e2e8f0"><?= $h($n['mensaje']) ?></div>
                            <div class="texto-suave small"><?= date('d/m/Y H:i', strtotime($n['creado_en'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($ok !== null): ?>
            <div class="alert alert-<?= $fallo ? 'warning' : 'success' ?>">
                Citas reasignadas: <strong><?= (int)$ok ?></strong>.
                <?php if ($fallo): ?> No se pudieron mover: <strong><?= (int)$fallo ?></strong> (el horario se ocupó o el médico ya no está disponible).<?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-funnel me-2"></i>¿De quién son las citas?</div>
            <div class="card-body">
                <form method="GET" action="index.php" class="row g-3">
                    <input type="hidden" name="controller" value="admin">
                    <input type="hidden" name="action" value="reasignar">
                    <div class="col-md-5">
                        <label class="form-label texto-suave">Médico que ya no atenderá</label>
                        <select name="origen" class="form-select" required>
                            <option value="">Seleccione…</option>
                            <?php foreach ($medicos as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= $origenId === (int)$m['id'] ? 'selected' : '' ?>>
                                    <?= $h($m['nombre'] . ' ' . $m['apellido']) ?><?= empty($m['estado']) ? ' (inactivo)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label texto-suave">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?= $h($desde) ?>" min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label texto-suave">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?= $h($hasta) ?>" min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Ver citas</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($origenId > 0): ?>
        <div class="card">
            <div class="card-body pt-3">
                <?php if (!$citas): ?>
                    <p class="texto-suave mb-0">Este médico no tiene citas pendientes o confirmadas en ese rango de fechas.</p>
                <?php else: ?>
                <form method="POST" action="index.php?controller=admin&action=reasignar"
                      onsubmit="return confirm('¿Reasignar las citas seleccionadas? Se avisará a los pacientes.');">
                    <input type="hidden" name="origen" value="<?= (int)$origenId ?>">
                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle">
                            <thead>
                                <tr><th>Fecha</th><th>Hora</th><th>Paciente</th><th>Motivo</th><th>Pasar a</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($citas as $c): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td><?= $h(substr($c['hora'], 0, 5)) ?></td>
                                    <td><?= $h($c['nombre'] . ' ' . $c['apellido']) ?></td>
                                    <td><?= $h($c['motivo'] ?: '—') ?></td>
                                    <td style="min-width:240px">
                                        <?php if ($c['candidatos']): ?>
                                            <select name="nuevo[<?= (int)$c['id'] ?>]" class="form-select form-select-sm">
                                                <option value="0">No mover</option>
                                                <?php foreach ($c['candidatos'] as $i => $m): ?>
                                                    <option value="<?= (int)$m['medico_id'] ?>" <?= $i === 0 ? 'selected' : '' ?>>
                                                        <?= $h($m['nombre'] . ' ' . $m['apellido']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Sin reemplazo disponible</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="texto-suave small">
                        Cada cita viene con el primer médico disponible ya elegido; puedes cambiarlo o dejarla en
                        «No mover». Las citas sin reemplazo debe reprogramarlas recepción.
                    </p>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-left-right"></i> Reasignar citas</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($pendientesAceptacion)): ?>
        <div class="card mt-4">
            <div class="card-header"><i class="bi bi-hourglass-split me-2"></i>Reasignaciones esperando respuesta del médico (<?= count($pendientesAceptacion) ?>)</div>
            <div class="card-body pt-3 text-light">
                <div class="table-responsive">
                    <table class="table tabla-oscura table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Fecha</th><th>Hora</th><th>Paciente</th><th>Antes con</th><th>Ahora con (debe aceptar)</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pendientesAceptacion as $pa): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($pa['fecha'])) ?></td>
                                <td><?= $h(substr($pa['hora'], 0, 5)) ?></td>
                                <td><?= $h($pa['nombre'] . ' ' . $pa['apellido']) ?></td>
                                <td><?= $h(trim(($pa['ant_nombre'] ?? '') . ' ' . ($pa['ant_apellido'] ?? '')) ?: '—') ?></td>
                                <td><?= $h($pa['nuevo_nombre'] . ' ' . $pa['nuevo_apellido']) ?> <span class="badge bg-warning text-dark ms-1">Pendiente</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="texto-suave small mt-2 mb-0">Si el médico rechaza, la cita vuelve al médico anterior y aparecerá otra vez en su lista.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
