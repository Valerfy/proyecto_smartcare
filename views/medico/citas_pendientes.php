<?php
// Citas reasignadas al médico: debe aceptarlas o rechazarlas.
// Variables que llegan del controlador: $citas, $respondidas, $mensaje, $mensajeTipo, $medico, $foto
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$tiposAlerta = ['success', 'warning', 'danger', 'info'];
$mensajeTipo = in_array($mensajeTipo ?? 'info', $tiposAlerta, true) ? $mensajeTipo : 'info';
$dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Citas reasignadas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/syles_medico.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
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
                <h5 class="mb-0 fw-bold">Citas reasignadas</h5>
            </div>
        </nav>

        <div class="p-4">
            <?php include __DIR__ . '/../components/volver.php'; ?>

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

            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?= $h($mensajeTipo) ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <?= $h($mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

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

<!-- Rechazar: el médico debe escribir una justificación -->
<div class="modal fade" id="modalRechazo" tabindex="-1" aria-labelledby="modalRechazoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?controller=medico&action=responderReasignacion" class="modal-content">
            <input type="hidden" name="reasignacion_id" id="rechazoCitaId" value="">
            <input type="hidden" name="decision" value="rechazar">
            <div class="modal-header">
                <h5 class="modal-title" id="modalRechazoTitulo"><i class="bi bi-x-circle text-danger me-2"></i>Rechazar cita reasignada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Cita: <strong id="rechazoDetalle"></strong></p>
                <p class="small text-muted">La cita no se cancela: seguirá pendiente de reasignación y el administrador verá tu justificación.</p>
                <label for="rechazoMotivo" class="form-label fw-semibold">Justificación <span class="text-danger">*</span></label>
                <textarea class="form-control" id="rechazoMotivo" name="motivo" rows="3"
                          minlength="5" maxlength="255" required
                          placeholder="Ej.: Tengo cirugía programada a esa hora / No atiendo ese día."></textarea>
                <div class="form-text"><span id="rechazoContador">0</span>/255 caracteres (mínimo 5)</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-x-lg"></i> Confirmar rechazo</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modal = document.getElementById('modalRechazo');
    if (!modal) return;
    var motivo = document.getElementById('rechazoMotivo');
    var contador = document.getElementById('rechazoContador');
    modal.addEventListener('show.bs.modal', function (ev) {
        var btn = ev.relatedTarget;
        document.getElementById('rechazoCitaId').value = btn ? btn.getAttribute('data-cita') : '';
        document.getElementById('rechazoDetalle').textContent = btn ? btn.getAttribute('data-detalle') : '';
        motivo.value = '';
        contador.textContent = '0';
    });
    modal.addEventListener('shown.bs.modal', function () { motivo.focus(); });
    motivo.addEventListener('input', function () { contador.textContent = motivo.value.length; });
})();
</script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
