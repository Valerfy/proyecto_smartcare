<?php
// Módulo de Procedimientos almacenados y Triggers (solo administrador).
// Variables: $userData, $fotoActual, $seccion, $f, $ejecutado, $reporte, $resumen,
//            $procedimientos, $triggers, $medicos
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$colorEstado = ['pendiente' => 'bg-warning text-dark', 'confirmada' => 'bg-info text-dark',
                'completada' => 'bg-success', 'cancelada' => 'bg-danger'];
$colorTipo   = ['Auditoría' => 'bg-primary', 'Optimización' => 'bg-success', 'Otro' => 'bg-secondary'];
$tiles = [
    'usuarios_activos'  => 'Usuarios activos',
    'pacientes'         => 'Pacientes',
    'medicos'           => 'Médicos',
    'citas_total'       => 'Citas (total)',
    'citas_pendientes'  => 'Citas pendientes',
    'citas_completadas' => 'Citas completadas',
    'citas_canceladas'  => 'Citas canceladas',
    'eventos_auditoria' => 'Eventos de auditoría',
];
$maxFilas = 500;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procedimientos y Triggers - SMARTCARE CNS</title>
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

        <h2 class="fw-bold text-white mb-1">Procedimientos almacenados y Triggers</h2>
        <p class="texto-suave mb-4">
            Demostración de la lógica que vive en el gestor de base de datos. El resumen y el reporte de abajo
            se obtienen llamando a procedimientos almacenados (<code>CALL sp_...</code>) desde el backend PHP.
        </p>

        <!-- sp_resumen_sistema -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-bar-chart me-2"></i>Resumen del sistema <code class="ms-2">CALL sp_resumen_sistema()</code></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($tiles as $clave => $etiqueta): ?>
                        <div class="col-6 col-md-3">
                            <div class="stat-tile">
                                <div class="valor"><?= (int)($resumen[$clave] ?? 0) ?></div>
                                <div class="etiqueta"><?= $h($etiqueta) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- sp_reporte_citas -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-table me-2"></i>Reporte de citas <code class="ms-2">CALL sp_reporte_citas(desde, hasta, médico, estado)</code></div>
            <div class="card-body">
                <form method="GET" action="index.php" class="row g-3 mb-3">
                    <input type="hidden" name="controller" value="admin">
                    <input type="hidden" name="action" value="procedimientos">
                    <input type="hidden" name="reporte" value="1">
                    <div class="col-md-2">
                        <label class="form-label texto-suave">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?= $h($f['desde']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label texto-suave">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?= $h($f['hasta']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label texto-suave">Médico</label>
                        <select name="medico_id" class="form-select">
                            <option value="">Todos</option>
                            <?php foreach ($medicos as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= (int)$f['medico_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                                    <?= $h($m['nombre'] . ' ' . $m['apellido']) ?><?= $m['especialidad_nombre'] ? ' — ' . $h($m['especialidad_nombre']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label texto-suave">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="">Todos</option>
                            <?php foreach (ProcedimientoModel::ESTADOS_CITA as $est): ?>
                                <option value="<?= $est ?>" <?= $f['estado'] === $est ? 'selected' : '' ?>><?= ucfirst($est) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-play-fill"></i> Ejecutar</button>
                    </div>
                </form>

                <?php if ($ejecutado): ?>
                    <p class="texto-suave mb-2">
                        <?= count($reporte) ?> resultado<?= count($reporte) === 1 ? '' : 's' ?>
                        <?= count($reporte) > $maxFilas ? '(se muestran los primeros ' . $maxFilas . ')' : '' ?>
                    </p>
                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle">
                            <thead>
                                <tr><th>#</th><th>Fecha</th><th>Hora</th><th>Estado</th><th>Paciente</th><th>CI</th><th>Médico</th><th>Especialidad</th><th>Costo (Bs.)</th></tr>
                            </thead>
                            <tbody>
                            <?php if (!$reporte): ?>
                                <tr><td colspan="9" class="text-center texto-suave py-4">Ninguna cita coincide con los filtros.</td></tr>
                            <?php endif; ?>
                            <?php foreach (array_slice($reporte, 0, $maxFilas) as $c): ?>
                                <tr>
                                    <td><?= (int)$c['cita_id'] ?></td>
                                    <td><?= $h(date('d/m/Y', strtotime($c['fecha']))) ?></td>
                                    <td><?= $h(substr($c['hora'], 0, 5)) ?></td>
                                    <td><span class="badge <?= $colorEstado[$c['estado']] ?? 'bg-secondary' ?>"><?= $h(ucfirst(str_replace('_', ' ', $c['estado']))) ?></span></td>
                                    <td><?= $h($c['paciente']) ?></td>
                                    <td><?= $h($c['ci']) ?></td>
                                    <td><?= $h($c['medico']) ?></td>
                                    <td><?= $h($c['especialidad']) ?></td>
                                    <td><?= $h(number_format((float)$c['costo_consulta'], 2)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="texto-suave mb-0">Elige los filtros que quieras (todos son opcionales) y pulsa <strong>Ejecutar</strong>.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catálogo de procedimientos -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-braces me-2"></i>Procedimientos almacenados en la base de datos (<?= count($procedimientos) ?>)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table tabla-bd align-middle">
                        <thead><tr><th>Procedimiento</th><th>Qué hace</th><th>Dónde se usa en el sistema</th></tr></thead>
                        <tbody>
                        <?php foreach ($procedimientos as $p): ?>
                            <tr>
                                <td><code><?= $h($p['nombre']) ?></code></td>
                                <td><?= $h($p['descripcion']) ?></td>
                                <td><?= $h($p['usado_en']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Catálogo de triggers -->
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Triggers en la base de datos (<?= count($triggers) ?>)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table tabla-bd align-middle">
                        <thead><tr><th>Trigger</th><th>Tabla</th><th>Momento</th><th>Evento</th><th>Tipo</th></tr></thead>
                        <tbody>
                        <?php foreach ($triggers as $t): ?>
                            <tr>
                                <td><code><?= $h($t['nombre']) ?></code></td>
                                <td><?= $h($t['tabla']) ?></td>
                                <td><?= $h($t['momento']) ?></td>
                                <td><?= $h($t['evento']) ?></td>
                                <td><span class="badge <?= $colorTipo[$t['tipo']] ?? 'bg-secondary' ?>"><?= $h($t['tipo']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
