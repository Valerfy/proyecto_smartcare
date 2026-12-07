<?php
<<<<<<< HEAD
// Citas por aceptar: administración le propone al médico atender citas de un colega que no estará.
=======
// Citas reasignadas al médico: debe aceptarlas o rechazarlas.
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
// Variables que llegan del controlador: $citas, $respondidas, $mensaje, $mensajeTipo, $medico, $foto
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$tiposAlerta = ['success', 'warning', 'danger', 'info'];
$mensajeTipo = in_array($mensajeTipo ?? 'info', $tiposAlerta, true) ? $mensajeTipo : 'info';
$diasSemana  = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

// Cómo se muestra cada resultado en el historial (lenguaje del médico, no del sistema)
$resultado = [
    'aceptada'  => ['success',   'La atiendes tú'],
    'rechazada' => ['danger',    'La rechazaste'],
    'cancelada' => ['secondary', 'Anulada por administración'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Citas por aceptar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/syles_medico.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="stylesheet" href="../assets/css/medico_solicitudes.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-content flex-grow-1">
        <nav class="navbar px-4 py-3 bg-white shadow-sm sticky-top">
            <div class="container-fluid">
                <button class="sidebar-toggle me-3 d-md-none" type="button" onclick="toggleSidebar()" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-bold">Citas por aceptar</h5>
            </div>
        </nav>

        <div class="p-4">
            <?php include __DIR__ . '/../components/volver.php'; ?>

<<<<<<< HEAD
=======
            <div class="alert alert-light border shadow-sm d-flex align-items-start gap-3">
                <i class="bi bi-info-circle-fill text-primary fs-4"></i>
                <div>
                    <strong>¿Qué es esto?</strong><br>
                    El administrador te propone atender estas citas de otro médico. La fecha y la hora no cambian.
                    <ul class="mb-0 mt-1 small">
                        <li><strong>Aceptar:</strong> la cita se registra en tu calendario y se avisa al paciente y a administración.</li>
                        <li><strong>Rechazar:</strong> debes escribir una justificación; la cita no se cancela, administración elegirá a otro médico.</li>
                    </ul>
                </div>
            </div>

>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?= $h($mensajeTipo) ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <?= $h($mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

<<<<<<< HEAD
            <!-- Cómo funciona -->
            <p class="text-muted mb-2">Cuando un colega de tu especialidad no puede atender a un paciente, administración te propone <strong>atenderlo tú</strong>. La fecha y la hora no cambian.</p>
            <div class="pasos mb-4">
                <div class="paso"><span class="paso-num">1</span><div><strong>Revisa la cita</strong><span>Fecha, hora y paciente.</span></div></div>
                <div class="paso"><span class="paso-num">2</span><div><strong>Acepta o rechaza</strong><span>Si rechazas, escribe el motivo; la cita no se pierde.</span></div></div>
                <div class="paso"><span class="paso-num">3</span><div><strong>Listo</strong><span>Si aceptas, pasa a tu agenda y se avisa al paciente.</span></div></div>
            </div>

            <div class="d-flex align-items-center gap-2 mb-3">
                <h6 class="fw-bold mb-0">Esperan tu respuesta</h6>
                <span class="badge rounded-pill <?= count($citas) ? 'bg-danger' : 'bg-secondary' ?>"><?= count($citas) ?></span>
            </div>

            <?php if (empty($citas)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="sin-citas">
                        <i class="bi bi-check2-circle"></i>
                        <p class="mt-2 mb-0 fw-semibold">Estás al día</p>
                        <p class="small mb-0">No tienes citas pendientes de aceptar.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($citas as $c):
                        $ts      = strtotime($c['fecha']);
                        $hora    = substr((string)$c['hora'], 0, 5);
                        $faltan  = (int)round(($ts - strtotime(date('Y-m-d'))) / 86400);
                        $antes   = trim(($c['ori_nombre'] ?? '') . ' ' . ($c['ori_apellido'] ?? ''));
                        $paciente = trim($c['pac_nombre'] . ' ' . $c['pac_apellido']);
                        $resumen  = $diasSemana[(int)date('w', $ts)] . ' ' . date('d/m/Y', $ts) . ' a las ' . $hora;
                    ?>
                        <div class="col-md-6 col-xxl-4">
                            <div class="cita-card <?= $faltan <= 1 ? 'urgente' : '' ?>">
                                <div class="cita-cabecera">
                                    <div class="cita-cuando">
                                        <span class="dia"><?= $h($diasSemana[(int)date('w', $ts)]) ?></span>
                                        <span class="fecha"><?= $h(date('d/m/Y', $ts)) ?></span>
                                    </div>
                                    <div class="text-end">
                                        <div class="cita-hora"><?= $h($hora) ?></div>
                                        <?php if ($faltan <= 0): ?>
                                            <span class="badge bg-danger mt-1">Hoy</span>
                                        <?php elseif ($faltan === 1): ?>
                                            <span class="badge bg-warning text-dark mt-1">Mañana</span>
                                        <?php else: ?>
                                            <span class="small text-muted d-block mt-1">En <?= $faltan ?> días</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="cita-cuerpo">
                                    <div class="cita-dato"><i class="bi bi-person-fill"></i>
                                        <div><?= $h($paciente) ?><small>CI <?= $h($c['pac_ci']) ?></small></div>
                                    </div>
                                    <div class="cita-dato"><i class="bi bi-chat-left-text"></i>
                                        <div><?= $h($c['motivo'] ?: 'Sin motivo indicado') ?><small>Motivo de la consulta</small></div>
                                    </div>
                                    <div class="cita-dato mb-0"><i class="bi bi-arrow-left-right"></i>
                                        <div><?= $antes !== '' ? 'Dr(a). ' . $h($antes) : '—' ?><small>Médico que no podrá atenderla · <?= $h($c['especialidad']) ?></small></div>
                                    </div>
                                </div>
                                <div class="cita-pie">
                                    <button type="button" class="btn btn-success"
                                            data-bs-toggle="modal" data-bs-target="#modalAceptar"
                                            data-id="<?= (int)$c['reasignacion_id'] ?>"
                                            data-paciente="<?= $h($paciente) ?>"
                                            data-cuando="<?= $h($resumen) ?>">
                                        <i class="bi bi-check-lg"></i> Aceptar
                                    </button>
                                    <button type="button" class="btn btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#modalRechazo"
                                            data-id="<?= (int)$c['reasignacion_id'] ?>"
                                            data-paciente="<?= $h($paciente) ?>"
                                            data-cuando="<?= $h($resumen) ?>">
                                        <i class="bi bi-x-lg"></i> No puedo
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($respondidas)): ?>
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white fw-bold py-3"><i class="bi bi-clock-history text-secondary me-2"></i>Mis respuestas recientes</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-4">Cita</th><th>Paciente</th><th>Era de</th><th>Resultado</th><th>Motivo / nota</th></tr></thead>
                        <tbody>
                        <?php foreach ($respondidas as $r):
                            [$bg, $txt] = $resultado[$r['estado']] ?? ['secondary', ucfirst((string)$r['estado'])];
                            $ori = trim(($r['ori_nombre'] ?? '') . ' ' . ($r['ori_apellido'] ?? '')); ?>
                            <tr>
                                <td class="ps-4 text-nowrap"><?= $h(date('d/m/Y', strtotime($r['fecha']))) ?> <?= $h(substr($r['hora'], 0, 5)) ?></td>
                                <td><?= $h($r['pac_nombre'] . ' ' . $r['pac_apellido']) ?></td>
                                <td><?= $ori !== '' ? 'Dr(a). ' . $h($ori) : '—' ?></td>
                                <td><span class="badge bg-<?= $bg ?>"><?= $h($txt) ?></span></td>
=======
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-arrow-left-right text-primary me-2"></i>
                    Pendientes de tu respuesta
                    <span class="badge rounded-pill bg-primary ms-2"><?= count($citas) ?></span>
                </div>

                <?php if (empty($citas)): ?>
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-check2-circle fs-1 text-success"></i>
                        <p class="mt-2 mb-0">No tienes citas pendientes de aceptación.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Fecha</th>
                                    <th>Hora</th>
                                    <th>Paciente</th>
                                    <th>CI</th>
                                    <th>Motivo</th>
                                    <th>Médico original</th>
                                    <th>Especialidad</th>
                                    <th class="text-end pe-4">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $c):
                                    $ts   = strtotime($c['fecha']);
                                    $antes = trim(($c['ori_nombre'] ?? '') . ' ' . ($c['ori_apellido'] ?? ''));
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold">
                                            <?= $dias[(int)date('w', $ts)] ?> <?= date('d/m/Y', $ts) ?>
                                            <?php if ($c['fecha'] === date('Y-m-d')): ?>
                                                <span class="badge bg-danger ms-1">Hoy</span>
                                            <?php elseif ($c['fecha'] === date('Y-m-d', strtotime('+1 day'))): ?>
                                                <span class="badge bg-warning text-dark ms-1">Mañana</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $h(substr($c['hora'], 0, 5)) ?></td>
                                        <td><?= $h($c['pac_nombre'] . ' ' . $c['pac_apellido']) ?></td>
                                        <td><?= $h($c['pac_ci']) ?></td>
                                        <td><?= $h($c['motivo'] ?: '—') ?></td>
                                        <td><?= $antes !== '' ? 'Dr(a). ' . $h($antes) : '—' ?></td>
                                        <td><?= $h($c['especialidad']) ?></td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <form method="POST" action="index.php?controller=medico&action=responderReasignacion" class="d-inline">
                                                <input type="hidden" name="reasignacion_id" value="<?= (int)$c['reasignacion_id'] ?>">
                                                <button type="submit" name="decision" value="aceptar" class="btn btn-success btn-sm me-1">
                                                    <i class="bi bi-check-lg"></i> Aceptar
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                    data-bs-toggle="modal" data-bs-target="#modalRechazo"
                                                    data-cita="<?= (int)$c['reasignacion_id'] ?>"
                                                    data-detalle="<?= $h($c['pac_nombre'] . ' ' . $c['pac_apellido'] . ' · ' . date('d/m/Y', $ts) . ' ' . substr($c['hora'], 0, 5)) ?>">
                                                <i class="bi bi-x-lg"></i> Rechazar
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($respondidas)): ?>
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white fw-bold py-3"><i class="bi bi-clock-history text-secondary me-2"></i>Respondidas recientemente</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-4">Cita</th><th>Paciente</th><th>Estado</th><th>Tu justificación</th></tr></thead>
                        <tbody>
                        <?php foreach ($respondidas as $r):
                            $bg = ['aceptada'=>'success','rechazada'=>'danger','cancelada'=>'secondary'][$r['estado']] ?? 'secondary'; ?>
                            <tr>
                                <td class="ps-4"><?= $h(date('d/m/Y', strtotime($r['fecha']))) ?> <?= $h(substr($r['hora'], 0, 5)) ?></td>
                                <td><?= $h($r['pac_nombre'] . ' ' . $r['pac_apellido']) ?></td>
                                <td><span class="badge bg-<?= $bg ?>"><?= $h($r['estado']) ?></span></td>
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
                                <td class="small text-muted"><?= $h($r['justificacion'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Aceptar: confirmación -->
<div class="modal fade" id="modalAceptar" tabindex="-1" aria-labelledby="modalAceptarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?controller=medico&action=responderReasignacion" class="modal-content">
<<<<<<< HEAD
            <input type="hidden" name="reasignacion_id" id="aceptarId" value="">
            <input type="hidden" name="decision" value="aceptar">
=======
            <input type="hidden" name="reasignacion_id" id="rechazoCitaId" value="">
            <input type="hidden" name="decision" value="rechazar">
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
            <div class="modal-header">
                <h5 class="modal-title" id="modalAceptarTitulo"><i class="bi bi-check-circle text-success me-2"></i>¿Atenderás esta cita?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
<<<<<<< HEAD
                <p class="mb-1"><strong id="aceptarPaciente"></strong></p>
                <p class="mb-3" id="aceptarCuando"></p>
                <p class="small text-muted mb-0">La cita se agregará a tu agenda y se avisará al paciente y a administración. La fecha y la hora no cambian.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Volver</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> Sí, la atenderé</button>
            </div>
        </form>
    </div>
</div>

<!-- Rechazar: el médico debe escribir el motivo -->
<div class="modal fade" id="modalRechazo" tabindex="-1" aria-labelledby="modalRechazoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?controller=medico&action=responderReasignacion" class="modal-content">
            <input type="hidden" name="reasignacion_id" id="rechazoCitaId" value="">
            <input type="hidden" name="decision" value="rechazar">
            <div class="modal-header">
                <h5 class="modal-title" id="modalRechazoTitulo"><i class="bi bi-x-circle text-danger me-2"></i>No puedo atender esta cita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1"><strong id="rechazoPaciente"></strong></p>
                <p class="mb-3" id="rechazoCuando"></p>
                <p class="small text-muted">La cita <strong>no se cancela</strong>: administración verá tu motivo y le propondrá la cita a otro médico.</p>
                <label for="rechazoMotivo" class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
=======
                <p class="mb-2">Cita: <strong id="rechazoDetalle"></strong></p>
                <p class="small text-muted">La cita no se cancela: seguirá pendiente de reasignación y el administrador verá tu justificación.</p>
                <label for="rechazoMotivo" class="form-label fw-semibold">Justificación <span class="text-danger">*</span></label>
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
                <textarea class="form-control" id="rechazoMotivo" name="motivo" rows="3"
                          minlength="5" maxlength="255" required
                          placeholder="Ej.: Tengo cirugía programada a esa hora / No atiendo ese día."></textarea>
                <div class="form-text"><span id="rechazoContador">0</span>/255 caracteres (mínimo 5)</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Volver</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-x-lg"></i> Enviar rechazo</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    function porId(i) { return document.getElementById(i); }

    // Aceptar
    var mAceptar = porId('modalAceptar');
    if (mAceptar) mAceptar.addEventListener('show.bs.modal', function (ev) {
        var b = ev.relatedTarget; if (!b) return;
        porId('aceptarId').value = b.getAttribute('data-id');
        porId('aceptarPaciente').textContent = b.getAttribute('data-paciente');
        porId('aceptarCuando').textContent = b.getAttribute('data-cuando');
    });

    // Rechazar
    var mRechazo = porId('modalRechazo'), motivo = porId('rechazoMotivo'), contador = porId('rechazoContador');
    if (mRechazo) {
        mRechazo.addEventListener('show.bs.modal', function (ev) {
            var b = ev.relatedTarget; if (!b) return;
            porId('rechazoCitaId').value = b.getAttribute('data-id');
            porId('rechazoPaciente').textContent = b.getAttribute('data-paciente');
            porId('rechazoCuando').textContent = b.getAttribute('data-cuando');
            motivo.value = ''; contador.textContent = '0';
        });
        mRechazo.addEventListener('shown.bs.modal', function () { motivo.focus(); });
        motivo.addEventListener('input', function () { contador.textContent = motivo.value.length; });
    }

    // Evita enviar dos veces la misma respuesta
    document.querySelectorAll('.modal form').forEach(function (fm) {
        fm.addEventListener('submit', function () {
            var b = fm.querySelector('button[type=submit]'); if (b) b.disabled = true;
        });
    });
})();
</script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
