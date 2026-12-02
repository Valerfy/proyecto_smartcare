<?php require_once __DIR__ . '/../components/reporte_utils.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/syles_medico.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
    <?= rep_estilos_graficos() ?>
</head>
<body>
<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content flex-grow-1">
        <nav class="topbar navbar px-4 py-3 bg-white shadow-sm mb-4">
            <div class="container-fluid">
                <button class="sidebar-toggle me-3 d-md-none" type="button" onclick="toggleSidebar()" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-bar-graph me-2"></i>Reportes Clínicos</h5>
            </div>
        </nav>

        <div class="p-4">
            <?php include __DIR__ . '/../components/volver.php'; ?>

            <?php
                $periodoAnt      = $periodoAnt      ?? null;
                $estadisticasAnt = $estadisticasAnt ?? null;

                $totalCitas       = rep_total_citas($estadisticas);
                $totalCompletadas = rep_estado($estadisticas, 'completada');
                $totalPendientes  = rep_estado($estadisticas, 'pendiente');
                $totalCanceladas  = rep_estado($estadisticas, 'cancelada');
                $pacUnicos        = (int)$estadisticas['pacientes_unicos'];

                $antCompletadas = $estadisticasAnt ? rep_estado($estadisticasAnt, 'completada') : null;
                $antPendientes  = $estadisticasAnt ? rep_estado($estadisticasAnt, 'pendiente')  : null;
                $antCanceladas  = $estadisticasAnt ? rep_estado($estadisticasAnt, 'cancelada')  : null;
                $antPacientes   = $estadisticasAnt ? (int)$estadisticasAnt['pacientes_unicos']   : null;

                $urlReporte = function (array $extra = []) use ($fechaDesde, $fechaHasta, $pacienteId, $tipoSangre, $compatibles) {
                    $base = [
                        'controller'  => 'medico',
                        'action'      => 'reportes',
                        'fecha_desde' => $fechaDesde,
                        'fecha_hasta' => $fechaHasta,
                        'paciente_id' => $pacienteId,
                        'tipo_sangre' => $tipoSangre,
                        'compatibles' => $compatibles ? 1 : null,
                    ];
                    $q = array_filter(array_merge($base, $extra), fn($v) => $v !== '' && $v !== null);
                    return 'index.php?' . http_build_query($q);
                };
            ?>

            <?php if ($tipoSangre !== ''): ?>
            <div class="alert alert-danger d-flex align-items-center justify-content-between py-2 mb-3">
                <span>
                    <i class="bi bi-droplet-fill me-2"></i>
                    Mostrando solo pacientes con sangre <strong><?= htmlspecialchars($tipoSangre) ?></strong>.
                </span>
                <a class="btn btn-sm btn-outline-danger" href="<?= htmlspecialchars($urlReporte(['tipo_sangre' => null, 'compatibles' => null])) ?>">
                    <i class="bi bi-x-lg me-1"></i>Quitar filtro
                </a>
            </div>
            <?php endif; ?>

            <div class="row g-3 mb-2">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm text-center p-3 h-100">
                        <i class="bi bi-check-circle-fill text-success fs-2 mb-2"></i>
                        <h3 class="fw-bold mb-0"><?= $totalCompletadas ?></h3>
                        <small class="text-muted">Citas Completadas</small>
                        <div class="small fw-semibold mt-1"><?= rep_pct($totalCompletadas, $totalCitas) ?> del total</div>
                        <div class="mt-1"><?= rep_delta($totalCompletadas, $antCompletadas, true) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm text-center p-3 h-100">
                        <i class="bi bi-clock-fill text-warning fs-2 mb-2"></i>
                        <h3 class="fw-bold mb-0"><?= $totalPendientes ?></h3>
                        <small class="text-muted">Citas Pendientes</small>
                        <div class="small fw-semibold mt-1"><?= rep_pct($totalPendientes, $totalCitas) ?> del total</div>
                        <div class="mt-1"><?= rep_delta($totalPendientes, $antPendientes, null) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm text-center p-3 h-100">
                        <i class="bi bi-x-circle-fill text-danger fs-2 mb-2"></i>
                        <h3 class="fw-bold mb-0"><?= $totalCanceladas ?></h3>
                        <small class="text-muted">Citas Canceladas</small>
                        <div class="small fw-semibold mt-1"><?= rep_pct($totalCanceladas, $totalCitas) ?> del total</div>
                        <div class="mt-1"><?= rep_delta($totalCanceladas, $antCanceladas, false) ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm text-center p-3 h-100">
                        <i class="bi bi-people-fill text-primary fs-2 mb-2"></i>
                        <h3 class="fw-bold mb-0"><?= $pacUnicos ?></h3>
                        <small class="text-muted">Pacientes Únicos</small>
                        <div class="small fw-semibold mt-1">&nbsp;</div>
                        <div class="mt-1"><?= rep_delta($pacUnicos, $antPacientes, true) ?></div>
                    </div>
                </div>
            </div>
            <p class="small text-muted mb-4">
                <?php if ($periodoAnt): ?>
                    <i class="bi bi-arrow-left-right me-1"></i>
                    Comparado con el periodo anterior (<?= rep_fecha($periodoAnt[0]) ?> al <?= rep_fecha($periodoAnt[1]) ?>).
                <?php else: ?>
                    <i class="bi bi-info-circle me-1"></i>
                    Indica <strong>Desde</strong> y <strong>Hasta</strong> en el filtro para comparar con el periodo anterior.
                <?php endif; ?>
                Porcentajes sobre el total de citas del periodo (<?= $totalCitas ?>, incluye confirmadas).
            </p>

            <?php
                $itemsEstado = rep_items_estado($estadisticas);
                $itemsDiag   = rep_items_diagnosticos($historiales, 4);
                $itemsTrat   = rep_items_tratamientos($tratamientos);
                $totalDiag   = array_sum(array_column($itemsDiag, 'valor'));
                $totalTrat   = array_sum(array_column($itemsTrat, 'valor'));
            ?>
            <div class="row g-3 mb-3">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Citas por estado</h6>
                            <p class="small text-muted mb-3">Cómo terminó la agenda en el periodo</p>
                            <?= rep_dona($itemsEstado, (string)$totalCitas, 'citas') ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-0"><i class="bi bi-clipboard2-pulse me-2"></i>Diagnósticos frecuentes</h6>
                            <p class="small text-muted mb-3">Los 4 más repetidos; el resto en Otros</p>
                            <?= rep_dona($itemsDiag, (string)$totalDiag, 'consultas') ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-0"><i class="bi bi-capsule me-2"></i>Tratamientos</h6>
                            <p class="small text-muted mb-3">Iniciados en el periodo</p>
                            <?= rep_dona($itemsTrat, (string)$totalTrat, 'tratamientos') ?>
                            <?php if ($totalTrat > 0): ?>
                                <?php if ((int)$tratamientos['vencidos'] > 0): ?>
                                    <p class="rg-nota alerta mb-0"><i class="bi bi-exclamation-triangle me-1"></i><?= (int)$tratamientos['vencidos'] ?> con control vencido</p>
                                <?php else: ?>
                                    <p class="rg-nota mb-0">Sin controles vencidos</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php
                $etiquetasDia = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
                $nombresDia   = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
                $maxDia       = max($porDia);
                $diaTop       = $maxDia > 0 ? array_search($maxDia, $porDia, true) : null;

                $itemsSangre = [];
                foreach ($conteoSangre as $tipo => $n) {
                    $esTipo = $tipo !== 'Sin registrar';
                    $itemsSangre[] = [
                        'label'  => $tipo,
                        'valor'  => $n,
                        'color'  => $esTipo ? rep_color_sangre($tipo) : '#94a3b8',
                        'href'   => $esTipo ? $urlReporte(['tipo_sangre' => ($tipoSangre === $tipo ? null : $tipo)]) : null,
                        'activo' => $esTipo && $tipoSangre === $tipo,
                    ];
                }
                $totalPac      = array_sum($conteoSangre);
                $sinRegistrar  = (int)$conteoSangre['Sin registrar'];
            ?>
            <div class="row g-3 mb-4">
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill me-2"></i>Carga por día de la semana</h6>
                            <p class="small text-muted mb-3">Citas no canceladas del periodo</p>
                            <?= rep_barras($etiquetasDia, $porDia) ?>
                            <?php if ($diaTop !== null): ?>
                                <p class="rg-nota mb-0">Día más cargado: <strong><?= $nombresDia[$diaTop] ?></strong> (<?= $maxDia ?> citas)</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-0"><i class="bi bi-droplet-fill me-2"></i>Pacientes por tipo de sangre</h6>
                            <p class="small text-muted mb-3">Toca un tipo para ver quiénes lo tienen</p>
                            <?= rep_dona($itemsSangre, (string)$totalPac, 'pacientes', true) ?>
                            <?php if ($totalPac > 0 && $sinRegistrar > 0): ?>
                                <p class="rg-nota alerta mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    <?= $sinRegistrar ?> de <?= $totalPac ?> pacientes no tienen el tipo de sangre registrado.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($tipoSangre !== ''): ?>
            <?php
                $nExactos     = count(array_filter($donantes, fn($d) => $d['exacto']));
                $nCompatibles = count($donantes) - $nExactos;
            ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <span class="fw-bold">
                        <i class="bi bi-people me-2"></i>
                        Pacientes con sangre <span class="badge bg-danger"><?= htmlspecialchars($tipoSangre) ?></span>
                        <span class="badge bg-secondary ms-1"><?= $nExactos ?> con el mismo tipo</span>
                        <?php if ($compatibles): ?>
                            <span class="badge bg-info text-dark ms-1"><?= $nCompatibles ?> compatibles</span>
                        <?php endif; ?>
                    </span>
                    <?php if ($compatibles): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($urlReporte(['compatibles' => null])) ?>">Solo el mismo tipo</a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline-danger" href="<?= htmlspecialchars($urlReporte(['compatibles' => 1])) ?>">
                            <i class="bi bi-plus-circle me-1"></i>Incluir donantes compatibles
                        </a>
                    <?php endif; ?>
                </div>
                <?php if (empty($donantes)): ?>
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-droplet fs-1 d-block mb-2"></i>
                        Ninguno de tus pacientes tiene registrado el tipo <?= htmlspecialchars($tipoSangre) ?>.
                        <?php if (!$compatibles): ?>
                            <div class="mt-2"><a href="<?= htmlspecialchars($urlReporte(['compatibles' => 1])) ?>">Buscar también donantes compatibles</a></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3">Paciente</th>
                                <th>CI</th>
                                <th class="text-center">Sangre</th>
                                <th>Edad</th>
                                <th>Teléfono</th>
                                <th>Última visita</th>
                                <th class="text-center">Citas</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($donantes as $d): ?>
                            <?php $edad = rep_edad($d['fecha_nac'] ?? null); ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($d['ci']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-danger"><?= htmlspecialchars($d['tipo_sangre']) ?></span>
                                    <?php if (!$d['exacto']): ?><div><small class="text-muted">compatible</small></div><?php endif; ?>
                                </td>
                                <td>
                                    <?= $edad !== null ? $edad . ' años' : '—' ?>
                                    <?php if ($edad !== null && $edad < 18): ?><span class="badge bg-warning text-dark ms-1">Menor</span><?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($d['telefono'])): ?>
                                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $d['telefono'])) ?>" class="text-decoration-none">
                                            <i class="bi bi-telephone me-1"></i><?= htmlspecialchars($d['telefono']) ?>
                                        </a>
                                    <?php else: ?><span class="text-muted">Sin teléfono</span><?php endif; ?>
                                </td>
                                <td class="text-muted"><?= !empty($d['ultima_visita']) ? rep_fecha($d['ultima_visita']) : '—' ?></td>
                                <td class="text-center"><?= (int)$d['total_citas'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted">
                    Solo aparecen pacientes que han tenido citas contigo. Verifica la aptitud del donante antes de contactarlo.
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-funnel me-2"></i>Filtrar Reporte</h6>
                    <form method="GET" action="index.php" class="row g-3 align-items-end">
                        <input type="hidden" name="controller" value="medico">
                        <input type="hidden" name="action" value="reportes">

                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Desde</label>
                            <input type="date" name="fecha_desde" class="form-control"
                                   value="<?= htmlspecialchars($fechaDesde) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Hasta</label>
                            <input type="date" name="fecha_hasta" class="form-control"
                                   value="<?= htmlspecialchars($fechaHasta) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Paciente (opcional)</label>
                            <select name="paciente_id" class="form-select">
                                <option value="">— Todos los pacientes —</option>
                                <?php foreach ($pacientes as $p): ?>
                                    <option value="<?= $p['id'] ?>"
                                        <?= ($pacienteId == $p['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre'] . ' (' . $p['ci'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Tipo de sangre</label>
                            <select name="tipo_sangre" class="form-select">
                                <option value="">— Todos —</option>
                                <?php foreach (ReporteModel::TIPOS_SANGRE as $t): ?>
                                    <option value="<?= htmlspecialchars($t) ?>" <?= $tipoSangre === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="compatibles" value="1" id="chkCompat" <?= $compatibles ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="chkCompat">Incluir compatibles</label>
                            </div>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-search me-1"></i> Filtrar
                            </button>
                            <a href="index.php?controller=medico&action=reportes"
                               class="btn btn-outline-secondary">
                                <i class="bi bi-x"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-bold">
                        <i class="bi bi-journal-medical me-2"></i>
                        Historial Clínico
                        <span class="badge bg-secondary ms-2"><?= count($historiales) ?> registros</span>
                        <?php if ($tipoSangre !== ''): ?>
                            <span class="badge bg-danger ms-1"><?= htmlspecialchars($tipoSangre) ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if (!empty($historiales) || !empty($donantes)): ?>
                    <?php
                        $qsPdf = http_build_query(array_filter([
                            'controller'  => 'medico',
                            'action'      => 'exportarReportePDF',
                            'fecha_desde' => $fechaDesde,
                            'fecha_hasta' => $fechaHasta,
                            'paciente_id' => $pacienteId,
                            'tipo_sangre' => $tipoSangre,
                            'compatibles' => $compatibles ? 1 : null,
                        ], fn($v) => $v !== '' && $v !== null));
                    ?>
                    <a href="index.php?<?= htmlspecialchars($qsPdf) ?>"
                       target="_blank"
                       class="btn btn-danger btn-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
                    </a>
                    <?php endif; ?>
                </div>

                <?php if (empty($historiales)): ?>
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        No se encontraron registros con los filtros aplicados.
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4 py-3">Fecha</th>
                                <th>Paciente</th>
                                <th>CI</th>
                                <th>Motivo</th>
                                <th>Diagnóstico</th>
                                <th>Tipo Sangre</th>
                                <th>Presión</th>
                                <th>Peso / Talla</th>
                                <th>Medicamentos</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($historiales as $h): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?= date('d/m/Y', strtotime($h['fecha'])) ?></div>
                                    <small class="text-muted"><?= date('H:i', strtotime($h['hora'])) ?></small>
                                </td>
                                <td class="fw-bold"><?= htmlspecialchars($h['nombre'] . ' ' . $h['apellido']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($h['ci']) ?></td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width:120px;"
                                          title="<?= htmlspecialchars($h['motivo'] ?? '') ?>">
                                        <?= htmlspecialchars($h['motivo'] ?? '—') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width:160px;"
                                          title="<?= htmlspecialchars($h['diagnostico']) ?>">
                                        <?= htmlspecialchars($h['diagnostico']) ?>
                                    </span>
                                    <?php if (!empty($h['alergias'])): ?>
                                        <br><small class="text-warning">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            <?= htmlspecialchars($h['alergias']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($h['tipo_sangre'])): ?>
                                        <span class="badge bg-danger"><?= htmlspecialchars($h['tipo_sangre']) ?></span>
                                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                </td>
                                <td class="text-muted"><?= htmlspecialchars($h['presion_arterial'] ?? '—') ?></td>
                                <td class="text-muted">
                                    <?php
                                        $l = [];
                                        if (!empty($h['peso']))  $l[] = $h['peso']  . ' kg';
                                        if (!empty($h['talla'])) $l[] = $h['talla'] . ' m';
                                        echo $l ? implode(' / ', $l) : '—';
                                    ?>
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block text-info" style="max-width:140px;"
                                          title="<?= htmlspecialchars($h['medicamentos'] ?? '') ?>">
                                        <?= htmlspecialchars($h['medicamentos'] ?? '—') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
