<?php
// Reasignar citas (solo administrador).
// Variables: $userData, $fotoActual, $seccion, $mensajes, $medicos, $ausencia, $ausenciaId, $origenId, $desde, $hasta,
// $citas, $ausenciasVigentes, $respuestas, $notificaciones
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

        <h2 class="fw-bold text-white mb-1">Reasignación de citas</h2>
        <p class="texto-suave mb-4">
            Las citas de un médico ausente se proponen a otro médico <strong>de la misma especialidad</strong> con ese horario libre.
            La cita <strong>no cambia de médico hasta que el receptor la acepta</strong>; la fecha y la hora no cambian.
        </p>

        <?php foreach (($mensajes ?? []) as [$tipoMsg, $txtMsg]): ?>
            <div class="alert alert-<?= $h(in_array($tipoMsg, ['success','warning','danger','info'], true) ? $tipoMsg : 'info') ?>"><?= $h($txtMsg) ?></div>
        <?php endforeach; ?>

        <?php
        $etiquetaProceso = [
            'pendiente_envio'           => ['secondary', 'Pendiente de envío'],
            'pendiente_respuesta'       => ['warning text-dark', 'Pendiente de respuesta del médico'],
            'aceptada'                  => ['success', 'Aceptada'],
            'pendiente_nuevo_reemplazo' => ['danger', 'Rechazada: pendiente de nuevo reemplazo'],
        ];
        $etiquetaSol = ['pendiente_respuesta' => ['warning text-dark', 'Pendiente'], 'aceptada' => ['success', 'Aceptada'],
                        'rechazada' => ['danger', 'Rechazada'], 'cancelada' => ['secondary', 'Anulada / retirada']];
        ?>

        <!-- Respuestas de los médicos -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-chat-left-text me-2"></i>Respuestas de los médicos
                <?php $nPend = count(array_filter($respuestas, function ($r) { return $r['estado'] === 'pendiente_respuesta'; })); ?>
                <?php if ($nPend): ?><span class="badge bg-warning text-dark ms-1"><?= $nPend ?> esperando respuesta</span><?php endif; ?>
            </div>
            <div class="card-body pt-3 text-light">
                <?php if (empty($respuestas)): ?>
                    <p class="texto-suave mb-0">Todavía no se envió ninguna solicitud de reasignación.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table tabla-oscura table-hover align-middle mb-0">
                        <thead><tr>
                            <th>Médico ausente</th><th>Reemplazo propuesto</th><th>Paciente</th><th>Fecha y hora</th>
                            <th>Estado</th><th>Respuesta / justificación</th><th></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($respuestas as $r):
                            [$bg, $txt] = $etiquetaSol[$r['estado']] ?? ['secondary', $r['estado']];
                            $volverA = !empty($r['ausencia_id']) ? 'ausencia=' . (int)$r['ausencia_id'] : 'origen=' . (int)$r['medico_origen_id'];
                        ?>
                            <tr>
                                <td>Dr(a). <?= $h($r['ori_nombre'] . ' ' . $r['ori_apellido']) ?><br><small class="texto-suave"><?= $h($r['especialidad']) ?></small></td>
                                <td>Dr(a). <?= $h($r['des_nombre'] . ' ' . $r['des_apellido']) ?></td>
                                <td><?= $h($r['pac_nombre'] . ' ' . $r['pac_apellido']) ?></td>
                                <td><?= $h(date('d/m/Y', strtotime($r['fecha']))) ?> <?= $h(substr($r['hora'], 0, 5)) ?></td>
                                <td><span class="badge bg-<?= $bg ?>"><?= $h($txt) ?></span>
                                    <?php if ($r['estado'] === 'aceptada'): ?><br><small class="texto-suave">Ahora con Dr(a). <?= $h($r['des_nombre'] . ' ' . $r['des_apellido']) ?></small><?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if ($r['estado'] === 'rechazada'): ?>«<?= $h($r['justificacion']) ?>»
                                    <?php elseif ($r['estado'] === 'aceptada'): ?>Aceptada el <?= $h(date('d/m/Y H:i', strtotime((string)$r['respondido_en']))) ?>
                                    <?php elseif ($r['estado'] === 'cancelada'): ?><?= $h($r['justificacion'] ?: '—') ?>
                                    <?php else: ?>Sin respuesta todavía<?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($r['estado'] === 'pendiente_respuesta'): ?>
                                        <form method="POST" action="index.php?controller=admin&action=reasignar" class="d-inline"
                                              onsubmit="return confirm('¿Retirar esta solicitud para elegir a otro médico?');">
                                            <input type="hidden" name="accion" value="retirar">
                                            <input type="hidden" name="reasignacion_id" value="<?= (int)$r['reasignacion_id'] ?>">
                                            <?php if (!empty($r['ausencia_id'])): ?><input type="hidden" name="ausencia" value="<?= (int)$r['ausencia_id'] ?>">
                                            <?php else: ?><input type="hidden" name="origen" value="<?= (int)$r['medico_origen_id'] ?>"><?php endif; ?>
                                            <button class="btn btn-sm btn-outline-light">Retirar</button>
                                        </form>
                                    <?php elseif ($r['estado'] === 'rechazada' && (int)$r['ultimo_intento'] && (int)$r['medico_actual'] === (int)$r['medico_origen_id']): ?>
                                        <a class="btn btn-sm btn-primary" href="index.php?controller=admin&action=reasignar&<?= $volverA ?>">Elegir otro médico</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <?php if (!empty($notificaciones)):
                    $sinLeer = count(array_filter($notificaciones, function ($n) { return !(int)$n['leida']; }));
                    $iconoTipo = ['exito' => 'bi-check-circle-fill text-success', 'advertencia' => 'bi-exclamation-triangle-fill text-warning',
                                  'peligro' => 'bi-x-circle-fill text-danger', 'info' => 'bi-info-circle-fill text-info'];
                    $totalAvisos = count($notificaciones);
                ?>
                <hr class="border-secondary">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <strong>
                        <button type="button" id="btnToggleAvisos" class="btn btn-sm btn-outline-light me-1" onclick="toggleAvisos()" aria-expanded="false" title="Mostrar u ocultar avisos">
                            <i class="bi bi-chevron-down" id="iconToggleAvisos"></i>
                        </button>
                        Avisos recientes
                        <?php if ($sinLeer): ?><span class="badge rounded-pill bg-danger ms-1"><?= $sinLeer ?> nueva(s)</span><?php endif; ?>
                        <span class="badge bg-secondary ms-1"><?= $totalAvisos ?></span>
                    </strong>
                    <div class="d-flex gap-2 align-items-center">
                        
                        <?php if ($sinLeer): ?>
                        <form method="POST" action="index.php?controller=admin&action=marcarNotificaciones" class="m-0">
                            <button type="submit" class="btn btn-sm btn-outline-light"><i class="bi bi-check2-all"></i> Marcar como leídos</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div id="listaAvisos" style="display:none">
                    <?php foreach ($notificaciones as $idx => $n): ?>
                        <div class="aviso-item d-flex gap-3 py-2 border-bottom border-secondary <?= (int)$n['leida'] ? 'opacity-75' : '' ?>" data-idx="<?= $idx ?>">
                            <i class="bi <?= $iconoTipo[$n['tipo']] ?? $iconoTipo['info'] ?> fs-5"></i>
                            <div class="flex-grow-1">
                                <div class="fw-semibold text-white"><?= $h($n['titulo']) ?><?php if (!(int)$n['leida']): ?><span class="badge bg-danger ms-1">Nueva</span><?php endif; ?></div>
                                <div class="small" style="color:#e2e8f0"><?= $h($n['mensaje']) ?></div>
                                <div class="texto-suave small"><?= date('d/m/Y H:i', strtotime($n['creado_en'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p id="avisosResumen" class="texto-suave small mb-0 mt-1">
                    Hay <?= $totalAvisos ?> aviso(s). Pulsa la flecha o «Ver todo» para mostrarlos.
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acceso directo desde ausencias aprobadas -->
        <?php if (!empty($ausenciasVigentes)): ?>
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-calendar-x me-2"></i>Ausencias aprobadas</div>
            <div class="card-body pt-3 text-light">
                <div class="table-responsive">
                    <table class="table tabla-oscura table-hover align-middle mb-0">
                        <thead><tr><th>Médico</th><th>Especialidad</th><th>Fechas</th><th>Citas conservadas</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($ausenciasVigentes as $a): ?>
                            <tr class="<?= (int)$a['id'] === (int)$ausenciaId ? 'table-active' : '' ?>">
                                <td>Dr(a). <?= $h($a['nombre'] . ' ' . $a['apellido']) ?></td>
                                <td><?= $h($a['especialidad']) ?></td>
                                <td><?= $h(date('d/m/Y', strtotime($a['fecha_inicio']))) ?><?= $a['fecha_fin'] !== $a['fecha_inicio'] ? ' → ' . $h(date('d/m/Y', strtotime($a['fecha_fin']))) : '' ?></td>
                                <td><?= (int)$a['citas'] ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-primary" href="index.php?controller=admin&action=reasignar&ausencia=<?= (int)$a['id'] ?>">Reasignar citas</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$ausencia && $origenId <= 0): ?>
                <p class="texto-suave small mb-0 mt-3">
                    Elige una ausencia y pulsa <strong>Reasignar citas</strong>.
                    Si necesitas consultar citas de un médico sin ausencia registrada
                    (por ejemplo, si deja la institución), usa
                    <a href="index.php?controller=admin&action=reasignar&manual=1">Consulta manual</a>.
                </p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php
        // Solo mostrar "¿De quién son las citas?" tras ausencia aprobada o consulta manual
        $mostrarFiltroCitas = $ausencia || $origenId > 0 || (isset($_GET['manual']) && (string)$_GET['manual'] === '1');
        ?>
        <?php if ($mostrarFiltroCitas): ?>
        <!-- ¿De quién son las citas? (solo tras ausencia aprobada o consulta manual) -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-funnel me-2"></i>¿De quién son las citas?</div>
            <div class="card-body">
                <?php if ($ausencia): ?>
                    <div class="alert alert-info mb-0">
                        <strong>Ausencia aprobada de Dr(a). <?= $h($ausencia['nombre'] . ' ' . $ausencia['apellido']) ?></strong>
                        · <?= $h($ausencia['especialidad']) ?> ·
                        <?= $h(date('d/m/Y', strtotime($ausencia['fecha_inicio']))) ?><?= $ausencia['fecha_fin'] !== $ausencia['fecha_inicio'] ? ' → ' . $h(date('d/m/Y', strtotime($ausencia['fecha_fin']))) : '' ?>.
                        Los datos se tomaron de la solicitud; solo falta elegir los reemplazos.
                        <a class="ms-2" href="index.php?controller=admin&action=reasignar">Volver</a>
                    </div>
                <?php else: ?>
                <p class="texto-suave small">Consulta manual de citas futuras de un médico (por ejemplo, si deja la institución).</p>
                <form method="GET" action="index.php" class="row g-3">
                    <input type="hidden" name="controller" value="admin">
                    <input type="hidden" name="action" value="reasignar">
                    <input type="hidden" name="manual" value="1">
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
                    <div class="col-md-2"><label class="form-label texto-suave">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?= $h($desde) ?>" min="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-2"><label class="form-label texto-suave">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?= $h($hasta) ?>" min="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Ver citas</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif (empty($ausenciasVigentes)): ?>
        <!-- Sin ausencias: ofrecer consulta manual para no dejar la página vacía -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-funnel me-2"></i>¿De quién son las citas?</div>
            <div class="card-body">
                <p class="texto-suave small">No hay ausencias aprobadas pendientes. Puedes consultar manualmente las citas futuras de un médico.</p>
                <form method="GET" action="index.php" class="row g-3">
                    <input type="hidden" name="controller" value="admin">
                    <input type="hidden" name="action" value="reasignar">
                    <input type="hidden" name="manual" value="1">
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
                    <div class="col-md-2"><label class="form-label texto-suave">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?= $h($desde) ?>" min="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-2"><label class="form-label texto-suave">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?= $h($hasta) ?>" min="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Ver citas</button></div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($ausencia || $origenId > 0): ?>
        <div class="card mb-4">
            <div class="card-body pt-3">
                <?php if (!$citas): ?>
                    <p class="texto-suave mb-0">No hay citas pendientes o confirmadas para reasignar en este caso.</p>
                <?php else: ?>
                <form method="POST" action="index.php?controller=admin&action=reasignar"
                      onsubmit="return confirm('¿Enviar las solicitudes seleccionadas? Cada médico deberá aceptarlas.');">
                    <input type="hidden" name="accion" value="enviar">
                    <input type="hidden" name="origen" value="<?= (int)$origenId ?>">
                    <input type="hidden" name="ausencia" value="<?= (int)$ausenciaId ?>">
                    <input type="hidden" name="desde" value="<?= $h($desde) ?>">
                    <input type="hidden" name="hasta" value="<?= $h($hasta) ?>">
                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle">
                            <thead><tr><th>Fecha</th><th>Hora</th><th>Paciente</th><th>Motivo</th><th>Estado del proceso</th><th>Reemplazo</th></tr></thead>
                            <tbody>
                            <?php foreach ($citas as $c):
                                [$bg, $txt] = $etiquetaProceso[$c['proceso']] ?? ['secondary', $c['proceso']]; ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td><?= $h(substr($c['hora'], 0, 5)) ?></td>
                                    <td><?= $h($c['nombre'] . ' ' . $c['apellido']) ?></td>
                                    <td><?= $h($c['motivo'] ?: '—') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $bg ?>"><?= $h($txt) ?></span>
                                        <?php if ($c['intentos'] > 1): ?><small class="d-block texto-suave"><?= (int)$c['intentos'] ?> intentos</small><?php endif; ?>
                                        <?php if ($c['proceso'] === 'pendiente_nuevo_reemplazo' && $c['ultimo']): ?>
                                            <small class="d-block texto-suave">Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?> rechazó: «<?= $h($c['ultimo']['justificacion']) ?>»</small>
                                        <?php elseif ($c['proceso'] === 'pendiente_respuesta' && $c['ultimo']): ?>
                                            <small class="d-block texto-suave">Enviada a Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?></small>
                                        <?php elseif ($c['proceso'] === 'aceptada' && $c['ultimo']): ?>
                                            <small class="d-block texto-suave">Ahora con Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width:240px">
                                        <?php if (in_array($c['proceso'], ['pendiente_envio', 'pendiente_nuevo_reemplazo'], true)): ?>
                                            <?php if ($c['candidatos']): ?>
                                                <select name="nuevo[<?= (int)$c['id'] ?>]" class="form-select form-select-sm">
                                                    <option value="0">No enviar ahora</option>
                                                    <?php foreach ($c['candidatos'] as $m): ?>
                                                        <option value="<?= (int)$m['medico_id'] ?>"><?= $h($m['nombre'] . ' ' . $m['apellido']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Sin reemplazo disponible</span>
                                            <?php endif; ?>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="texto-suave small">
                        Solo aparecen médicos de la misma especialidad, habilitados, que atienden en ese día y hora y sin otra cita ni solicitud en ese horario.
                        La disponibilidad se vuelve a comprobar en el servidor al enviar. Las citas sin reemplazo debe reprogramarlas recepción.
                    </p>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Enviar solicitudes</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
<script>
(function () {
    var MAX_REDUCIDO = 3; // cuántos avisos mostrar en modo reducido

    function $(id) { return document.getElementById(id); }

    function setAvisosVisibles(expandido) {
        var lista = $('listaAvisos');
        var resumen = $('avisosResumen');
        var btnVer = $('btnVerTodoAvisos');
        var btnRed = $('btnReducirAvisos');
        var icon = $('iconToggleAvisos');
        var btnToggle = $('btnToggleAvisos');
        if (!lista) return;

        var items = lista.querySelectorAll('.aviso-item');
        var total = items.length;

        if (!expandido) {
            // colapsado: ocultar lista
            lista.style.display = 'none';
            if (resumen) resumen.style.display = '';
            if (btnVer) btnVer.style.display = total > 0 ? '' : 'none';
            if (btnRed) btnRed.style.display = 'none';
            if (icon) { icon.className = 'bi bi-chevron-down'; }
            if (btnToggle) btnToggle.setAttribute('aria-expanded', 'false');
            return;
        }

        // expandido
        lista.style.display = '';
        if (resumen) resumen.style.display = 'none';
        if (icon) { icon.className = 'bi bi-chevron-up'; }
        if (btnToggle) btnToggle.setAttribute('aria-expanded', 'true');

        var modoTodo = lista.dataset.modo === 'todo';
        items.forEach(function (el, i) {
            el.style.display = (modoTodo || i < MAX_REDUCIDO) ? '' : 'none';
        });
        if (btnVer) btnVer.style.display = (!modoTodo && total > MAX_REDUCIDO) ? '' : 'none';
        if (btnRed) btnRed.style.display = (modoTodo && total > MAX_REDUCIDO) ? '' : 'none';
    }

    window.toggleAvisos = function () {
        var lista = $('listaAvisos');
        if (!lista) return;
        var abierto = lista.style.display !== 'none';
        if (!abierto) {
            lista.dataset.modo = 'reducido';
            setAvisosVisibles(true);
        } else {
            setAvisosVisibles(false);
        }
    };

    window.expandirAvisos = function () {
        var lista = $('listaAvisos');
        if (!lista) return;
        lista.dataset.modo = 'todo';
        setAvisosVisibles(true);
    };

    window.reducirAvisos = function () {
        var lista = $('listaAvisos');
        if (!lista) return;
        lista.dataset.modo = 'reducido';
        setAvisosVisibles(true);
    };

    // Estado inicial: avisos minimizados
    document.addEventListener('DOMContentLoaded', function () {
        setAvisosVisibles(false);
    });
})();
</script>
</body>
</html>
