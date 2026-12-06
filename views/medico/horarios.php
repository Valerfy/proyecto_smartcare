<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Mis Horarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/syles_medico.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content flex-grow-1">
        <nav class="navbar px-4 py-3 bg-white shadow-sm sticky-top">
            <div class="container-fluid">
                <button class="sidebar-toggle me-3 d-md-none" type="button" onclick="toggleSidebar()" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-bold">Mis Horarios y Solicitudes</h5>
            </div>
        </nav>

        <div class="p-4">
            <?php include __DIR__ . '/../components/volver.php'; ?>

            <?php if ($ok): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($ok) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Horario actual -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clock me-2"></i>Mi horario actual</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($horarios)): ?>
                        <p class="text-muted mb-0">Aún no tienes bloques de horario registrados.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                               <thead>
                                <tr>
                                    <th>Día</th><th>Mañana</th><th>Tarde</th>
                                </tr>
                            </thead>
<tbody>
    <?php
    // Agrupar por día
    $porDia = [];
    foreach ($horarios as $h) {
        $d = (int)$h['dia_semana'];
        $porDia[$d][] = $h;
    }

    $nombres = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];

    foreach ($porDia as $diaNum => $bloques):
        $manana = $tarde = null;
        foreach ($bloques as $b) {
            $ini = substr($b['hora_inicio'], 0, 5);
            $fin = substr($b['hora_fin'], 0, 5);
            if ($ini < '13:00') {
                $manana = "$ini a $fin";
            } else {
                $tarde = "$ini a $fin";
            }
        }
    ?>
        <tr>
            <td class="fw-semibold"><?= $nombres[$diaNum] ?></td>
            <td><?= $manana ?? '—' ?></td>
            <td><?= $tarde ?? '—' ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Fechas con horario INACTIVO (ausencias aprobadas) -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-calendar-x me-2"></i>Fechas con horario inactivo</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($ausenciasVigentes)): ?>
                        <p class="text-muted mb-0">No tienes ausencias aprobadas próximas. Tu horario semanal está activo.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Fechas</th><th>Estado del horario</th><th>Citas conservadas</th></tr></thead>
                                <tbody>
                                <?php foreach ($ausenciasVigentes as $a): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($a['fecha_inicio']))) ?>
                                            <?= $a['fecha_fin'] !== $a['fecha_inicio'] ? ' → ' . htmlspecialchars(date('d/m/Y', strtotime($a['fecha_fin']))) : '' ?>
                                        </td>
                                        <td><span class="badge bg-danger">INACTIVO / AUSENTE</span></td>
                                        <td>
                                            <?= (int)$a['citas_conservadas'] ?> cita(s)
                                            <?php if ((int)$a['citas_conservadas'] > 0): ?>
                                                <small class="text-muted d-block">Administración las reasignará a otro médico.</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="small text-muted mt-2 mb-0">Solo esas fechas quedan inactivas; el resto de tu horario no cambia.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">
                <!-- Formulario Ausencia -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-warning-subtle py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-calendar-x me-2"></i>Informar ausencia</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="index.php?controller=medico&action=crearSolicitud">
                                <input type="hidden" name="tipo" value="ausencia">
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small">Desde</label>
                                        <input type="date" name="fecha_inicio" class="form-control" min="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small">Hasta</label>
                                        <input type="date" name="fecha_fin" class="form-control" min="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Motivo</label>
                                    <select name="categoria" class="form-select" required>
                                        <option value="">Seleccione…</option>
                                        <?php foreach (SolicitudHorarioModel::CATEGORIAS as $k => $v): ?>
                                            <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Detalle</label>
                                    <textarea name="detalle" class="form-control" rows="2" maxlength="255"
                                        placeholder="Detalle breve. No escribas diagnósticos personales."></textarea>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="urgente" value="1" id="urgente">
                                    <label class="form-check-label" for="urgente">Es urgente (emergencia / enfermedad)</label>
                                </div>
                                <p class="small text-muted">Tu horario solo quedará INACTIVO en esas fechas cuando administración apruebe la solicitud. Mientras esté pendiente o si se rechaza, nada cambia.</p>
                                <button type="submit" class="btn btn-warning w-100">
                                    <i class="bi bi-send me-1"></i> Enviar solicitud de ausencia
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Formulario Cambio de horario -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-primary-subtle py-3">
                            <h6 class="mb-0 fw-bold"><i class="bi bi-arrow-repeat me-2"></i>Solicitar cambio de horario</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="index.php?controller=medico&action=crearSolicitud">
                                <input type="hidden" name="tipo" value="cambio_horario">
                                <div class="mb-3">
                                    <label class="form-label small">Día de la semana</label>
                                    <select name="dia_semana" class="form-select" required>
                                        <?php foreach ($dias as $n => $d): ?>
                                            <option value="<?= $n ?>"><?= $d ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small">Hora inicio</label>
                                        <input type="time" name="hora_inicio" class="form-control" step="1800" min="06:00" max="22:00" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small">Hora fin</label>
                                        <input type="time" name="hora_fin" class="form-control" step="1800" min="06:00" max="22:00" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">A partir de (fecha)</label>
                                    <input type="date" name="fecha_inicio" class="form-control"
                                           min="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Motivo</label>
                                    <select name="categoria" class="form-select" required>
                                        <option value="">Seleccione…</option>
                                        <?php foreach (SolicitudHorarioModel::CATEGORIAS as $k => $v): ?>
                                            <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Detalle</label>
                                    <textarea name="detalle" class="form-control" rows="2" maxlength="255"
                                        placeholder="Explica brevemente el cambio solicitado."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-send me-1"></i> Solicitar cambio
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mis solicitudes enviadas -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-list-check me-2"></i>Mis solicitudes enviadas</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($solicitudes)): ?>
                        <p class="text-muted p-4 mb-0">No has enviado ninguna solicitud todavía.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Tipo</th>
                                        <th>Fechas</th>
                                        <th>Estado</th>
                                        <th>Creada</th>
                                        <th class="text-end pe-3">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($solicitudes as $s): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <?= $s['tipo'] === 'ausencia' ? 'Ausencia' : 'Cambio de horario' ?>
                                                <?php if (!empty($s['urgente'])): ?>
                                                    <span class="badge bg-danger">Urgente</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($s['fecha_inicio']) ?>
                                                <?= $s['fecha_fin'] && $s['fecha_fin'] !== $s['fecha_inicio'] ? ' → ' . htmlspecialchars($s['fecha_fin']) : '' ?>
                                            </td>
                                            <td>
                                                <?php
                                                $badge = match($s['estado']) {
                                                    'pendiente' => 'warning',
                                                    'aprobada'  => 'success',
                                                    'rechazada' => 'danger',
                                                    'cancelada' => 'secondary',
                                                    default     => 'secondary'
                                                };
                                                ?>
                                                <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($s['estado']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars(substr($s['creado_en'], 0, 16)) ?></td>
                                            <td class="text-end pe-3">
                                                <?php if ($s['estado'] === 'pendiente'): ?>
                                                    <form method="POST" action="index.php?controller=medico&action=cancelarSolicitud" class="d-inline"
                                                          onsubmit="return confirm('¿Cancelar esta solicitud?')">
                                                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                        <button class="btn btn-sm btn-outline-danger">Cancelar</button>
                                                    </form>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>