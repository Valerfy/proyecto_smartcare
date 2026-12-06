<?php
/* FASE 3-B · Registro semanal de actividad médica (reemplaza al antiguo «Historial clínico»).
   Variables: $semana, $datos (o null si hubo error), $semanas, $errorCarga, $medico, $foto */
$h   = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$url = fn(string $fecha) => 'index.php?controller=medico&action=registroSemanal&fecha=' . urlencode($fecha);
$c   = $datos['citas'] ?? ['total' => 0, 'atendidas' => 0, 'pendientes' => 0, 'canceladas' => 0];
$act = $datos['actividades'] ?? ['pendientes' => [], 'realizadas' => [], 'otras' => []];
$nAct = count($act['pendientes']) + count($act['realizadas']) + count($act['otras']);
$estadoCls = ['activo' => 'success', 'completado' => 'secondary', 'suspendido' => 'warning'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Registro Semanal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/syles_medico.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="stylesheet" href="../assets/css/registro_semanal.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body>
<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content flex-grow-1">
        <nav class="topbar navbar px-4 py-3 bg-white shadow-sm mb-4">
            <button class="sidebar-toggle me-3 d-md-none" type="button" onclick="toggleSidebar()" aria-label="Abrir menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="container-fluid">
                <h5 class="mb-0 fw-bold">Registro Semanal</h5>
            </div>
        </nav>

        <div class="p-3 p-md-4">
            <?php include __DIR__ . '/../components/volver.php'; ?>

            <!-- Filtros de semana -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body rs-filtros">
                    <div class="rs-semana">
                        <div class="rs-semana-rel"><?= $h($semana['relativa']) ?></div>
                        <div class="rs-semana-rango"><i class="bi bi-calendar-week me-1"></i> <?= $h($semana['etiqueta']) ?></div>
                        <div class="small text-muted">Lunes a domingo</div>
                    </div>
                    <div class="rs-controles">
                        <a class="btn btn-sm btn-outline-secondary rs-nav" href="<?= $h($url($semana['anterior'])) ?>" title="Semana anterior">
                            <i class="bi bi-chevron-left"></i> Anterior
                        </a>
                        <a class="btn btn-sm <?= $semana['es_actual'] ? 'btn-success disabled' : 'btn-outline-success' ?> rs-nav"
                           href="<?= $h($url($semana['actual'])) ?>" <?= $semana['es_actual'] ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
                            Semana actual
                        </a>
                        <a class="btn btn-sm btn-outline-secondary rs-nav" href="<?= $h($url($semana['siguiente'])) ?>" title="Semana siguiente">
                            Siguiente <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                    <form method="GET" action="index.php" class="rs-form rs-nav-form">
                        <input type="hidden" name="controller" value="medico">
                        <input type="hidden" name="action" value="registroSemanal">
                        <label class="small text-muted mb-0" for="rsFecha">Una semana específica (cualquier día de ella)</label>
                        <div class="input-group input-group-sm">
                            <input type="date" id="rsFecha" name="fecha" class="form-control" required
                                   min="2000-01-01" value="<?= $h($semana['desde']) ?>">
                            <button class="btn btn-success" type="submit">Ver</button>
                        </div>
                    </form>
                    <?php if (!empty($semanas)): ?>
                    <form method="GET" action="index.php" class="rs-form rs-nav-form">
                        <input type="hidden" name="controller" value="medico">
                        <input type="hidden" name="action" value="registroSemanal">
                        <label class="small text-muted mb-0" for="rsSemanas">Semanas con actividad</label>
                        <select id="rsSemanas" name="fecha" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                            <?php $enLista = false; foreach ($semanas as $s): $sel = $s['lunes'] === $semana['desde']; $enLista = $enLista || $sel; ?>
                                <option value="<?= $h($s['lunes']) ?>" <?= $sel ? 'selected' : '' ?>><?= $h($s['etiqueta']) ?></option>
                            <?php endforeach; ?>
                            <?php if (!$enLista): ?>
                                <option value="<?= $h($semana['desde']) ?>" selected><?= $h($semana['etiqueta']) ?></option>
                            <?php endif; ?>
                        </select>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($semana['invalida']): ?>
                <div class="alert alert-warning border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>
                    La fecha indicada no es válida; se muestra la semana actual.</div>
            <?php endif; ?>

            <?php if ($errorCarga): ?>
                <div class="alert alert-danger border-0 shadow-sm" role="alert"><i class="bi bi-x-octagon-fill me-2"></i><?= $h($errorCarga) ?>
                    <a class="alert-link ms-2" href="<?= $h($url($semana['desde'])) ?>">Reintentar</a></div>
            <?php else: ?>

            <!-- A. Resumen de citas -->
            <div class="row g-3 mb-3">
                <?php foreach ([
                    ['Citas programadas', $c['total'],      'bi-calendar2-week',  'rs-k-total'],
                    ['Atendidas',         $c['atendidas'],  'bi-check2-circle',   'rs-k-ok'],
                    ['Pendientes',        $c['pendientes'], 'bi-hourglass-split', 'rs-k-pend'],
                    ['Canceladas',        $c['canceladas'], 'bi-x-circle',        'rs-k-canc'],
                ] as [$lbl, $n, $ico, $cls]): ?>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rs-kpi <?= $cls ?>">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="rs-kpi-l"><?= $h($lbl) ?></div>
                                <div class="rs-kpi-n"><?= (int)$n ?></div>
                            </div>
                            <i class="bi <?= $ico ?> rs-kpi-i"></i>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="small text-muted mb-3">
                «Programadas» incluye todas las citas de la semana (atendidas, pendientes y canceladas). «Pendientes» agrupa las citas
                pendientes, confirmadas y reasignadas aún sin atender.
            </p>

            <!-- Secciones -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white pt-3 pb-0 border-0">
                    <ul class="nav nav-tabs rs-tabs flex-nowrap overflow-auto" id="rsTabs" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#rs-atendidos" type="button" role="tab">Pacientes atendidos <span class="badge text-bg-light"><?= (int)($datos['pacientes_atendidos'] ?? 0) ?></span></button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rs-diagnosticos" type="button" role="tab">Diagnósticos <span class="badge text-bg-light"><?= count($datos['diagnosticos']) ?></span></button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rs-tratamientos" type="button" role="tab">Tratamientos y medicamentos <span class="badge text-bg-light"><?= count($datos['tratamientos']) + count($datos['medicamentos']) ?></span></button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rs-actividades" type="button" role="tab">Tareas y actividades <span class="badge text-bg-light"><?= $nAct ?></span></button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rs-observaciones" type="button" role="tab">Observaciones <span class="badge text-bg-light"><?= count($datos['observaciones']) ?></span></button></li>
                    </ul>
                </div>
                <div class="card-body tab-content">

                    <!-- B. Pacientes atendidos -->
                    <div class="tab-pane fade show active" id="rs-atendidos" role="tabpanel">
                        <p class="text-muted small">
                            <strong><?= (int)$datos['pacientes_atendidos'] ?></strong> paciente(s) distinto(s) en
                            <strong><?= count($datos['atenciones']) ?></strong> atención(es) realizada(s). Un paciente atendido dos veces se cuenta una sola vez como paciente.
                        </p>
                        <?php if (!$datos['atenciones']): ?>
                            <div class="rs-vacio"><i class="bi bi-people"></i>No hay atenciones realizadas en esta semana.</div>
                        <?php else: ?>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="bg-light"><th>Fecha de atención</th><th>Paciente</th><th>CI</th><th>Motivo</th><th>Consulta</th></tr></thead>
                            <tbody>
                            <?php foreach ($datos['atenciones'] as $a): ?>
                                <tr>
                                    <td><div class="fw-semibold"><?= $h($a['fecha']) ?></div><small class="text-muted"><?= $h($a['hora']) ?></small></td>
                                    <td class="fw-semibold"><?= $h($a['paciente']) ?></td>
                                    <td class="text-muted"><?= $h($a['ci']) ?></td>
                                    <td><?= $h($a['motivo'] ?? '—') ?></td>
                                    <td>
                                        <span class="badge rounded-pill text-bg-light border">Cita #<?= (int)$a['cita_id'] ?></span>
                                        <?php if ($a['tiene_historial']): ?><span class="badge rounded-pill text-bg-success">Con registro clínico</span>
                                        <?php else: ?><span class="badge rounded-pill text-bg-warning">Sin registro clínico</span><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>

                    <!-- C. Diagnósticos -->
                    <div class="tab-pane fade" id="rs-diagnosticos" role="tabpanel">
                        <?php if (!$datos['diagnosticos']): ?>
                            <div class="rs-vacio"><i class="bi bi-clipboard2-pulse"></i>No hay diagnósticos registrados en esta semana.</div>
                        <?php else: ?>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="bg-light"><th>Fecha</th><th>Paciente</th><th>Diagnóstico</th><th>Consulta</th></tr></thead>
                            <tbody>
                            <?php foreach ($datos['diagnosticos'] as $d): ?>
                                <tr>
                                    <td><div class="fw-semibold"><?= $h($d['fecha']) ?></div><small class="text-muted"><?= $h($d['hora']) ?></small></td>
                                    <td class="fw-semibold"><?= $h($d['paciente']) ?></td>
                                    <td class="rs-texto"><?= $h($d['diagnostico']) ?></td>
                                    <td><span class="badge rounded-pill text-bg-light border">Cita #<?= (int)$d['cita_id'] ?></span>
                                        <div class="small text-muted">Registrado: <?= $h($d['registrado_el'] ?? '—') ?></div></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>

                    <!-- D. Tratamientos y medicamentos -->
                    <div class="tab-pane fade" id="rs-tratamientos" role="tabpanel">
                        <h6 class="rs-sub"><i class="bi bi-bandaid me-2"></i>Tratamientos indicados</h6>
                        <?php if (!$datos['tratamientos']): ?>
                            <div class="rs-vacio rs-vacio-s">No hay tratamientos indicados en las consultas de esta semana.</div>
                        <?php else: ?>
                        <div class="table-responsive mb-4"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="bg-light"><th>Fecha</th><th>Paciente</th><th>Tratamiento</th><th>Estado</th><th>Fin previsto</th><th>Próx. control</th></tr></thead>
                            <tbody>
                            <?php foreach ($datos['tratamientos'] as $t): ?>
                                <tr>
                                    <td><?= $h($t['fecha'] ?? '—') ?></td>
                                    <td class="fw-semibold"><?= $h($t['paciente']) ?></td>
                                    <td class="rs-texto"><?= $h($t['descripcion']) ?></td>
                                    <td><span class="badge rounded-pill text-bg-<?= $estadoCls[$t['estado']] ?? 'secondary' ?>"><?= $h(ucfirst($t['estado'])) ?></span></td>
                                    <td class="text-muted"><?= $h($t['fin_prevista'] ?? '—') ?></td>
                                    <td class="text-muted"><?= $h($t['proximo_control'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>

                        <h6 class="rs-sub"><i class="bi bi-capsule me-2"></i>Medicamentos prescritos</h6>
                        <?php if (!$datos['medicamentos']): ?>
                            <div class="rs-vacio rs-vacio-s">No hay medicamentos prescritos en las consultas de esta semana.</div>
                        <?php else: ?>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead><tr class="bg-light"><th>Fecha</th><th>Paciente</th><th>Medicamentos</th><th>Indicaciones</th><th>Consulta</th></tr></thead>
                            <tbody>
                            <?php foreach ($datos['medicamentos'] as $m): ?>
                                <tr>
                                    <td><?= $h($m['fecha']) ?></td>
                                    <td class="fw-semibold"><?= $h($m['paciente']) ?></td>
                                    <td><?php foreach ($m['medicamentos'] as $n): ?><span class="badge rounded-pill text-bg-primary me-1 mb-1"><?= $h($n) ?></span><?php endforeach; ?>
                                        <?php if (!$m['medicamentos']): ?><span class="text-muted">—</span><?php endif; ?></td>
                                    <td class="rs-texto"><?= $h($m['receta'] ?? '—') ?></td>
                                    <td><span class="badge rounded-pill text-bg-light border">Cita #<?= (int)$m['cita_id'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>

                    <!-- E. Tareas y actividades -->
                    <div class="tab-pane fade" id="rs-actividades" role="tabpanel">
                        <p class="small text-muted">
                            El sistema aún no tiene un módulo de tareas. Aquí se muestran únicamente actividades reales registradas:
                            controles de tratamiento, seguimientos, solicitudes de horario y citas reasignadas.
                        </p>
                        <?php if (!$nAct): ?>
                            <div class="rs-vacio"><i class="bi bi-list-check"></i>No hay actividades registradas en esta semana.</div>
                        <?php endif; ?>
                        <?php foreach ([['pendientes', 'Pendientes', 'bi-hourglass-split'], ['realizadas', 'Realizadas', 'bi-check2-circle'], ['otras', 'Otras registradas', 'bi-collection']] as [$k, $tit, $ico]):
                            if (!$act[$k]) continue; ?>
                            <h6 class="rs-sub"><i class="bi <?= $ico ?> me-2"></i><?= $tit ?> <span class="badge text-bg-light"><?= count($act[$k]) ?></span></h6>
                            <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($act[$k] as $a): ?>
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold"><?= $h($a['titulo']) ?></div>
                                        <div class="small text-muted rs-texto"><?= $h($a['detalle']) ?></div>
                                        <div class="small text-muted"><?= $h($a['fecha']) ?></div>
                                    </div>
                                    <span class="badge rounded-pill text-bg-<?= $h($a['clase']) ?> text-wrap text-end"><?= $h($a['etiqueta']) ?></span>
                                </li>
                            <?php endforeach; ?>
                            </ul>
                        <?php endforeach; ?>
                        <?php if (empty($datos['reasignaciones_disponibles'])): ?>
                            <div class="small text-muted">No se pudieron consultar las citas reasignadas (¿migración de la Fase 2 sin aplicar?).</div>
                        <?php endif; ?>
                    </div>

                    <!-- F. Observaciones -->
                    <div class="tab-pane fade" id="rs-observaciones" role="tabpanel">
                        <?php if (!$datos['observaciones']): ?>
                            <div class="rs-vacio"><i class="bi bi-chat-left-text"></i>No hay observaciones médicas en esta semana.</div>
                        <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                        <?php foreach ($datos['observaciones'] as $o): ?>
                            <div class="rs-obs">
                                <div class="small text-muted"><?= $h($o['fecha']) ?> <?= $h($o['hora']) ?> · <strong><?= $h($o['paciente']) ?></strong> · <?= $h($o['origen']) ?></div>
                                <div class="rs-texto"><?= $h($o['texto']) ?></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Indicador de carga al cambiar de semana -->
<div class="rs-cargando" id="rsCargando" hidden role="status" aria-live="polite">
    <div class="spinner-border text-success" aria-hidden="true"></div>
    <div class="mt-2">Cargando semana…</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
<script src="../assets/js/registro_semanal.js"></script>
</body>
</html>
