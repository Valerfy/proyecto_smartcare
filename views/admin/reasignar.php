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
</head>
<body>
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
            cambian y al paciente le llega una notificación.
        </p>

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
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
