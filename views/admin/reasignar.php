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
    <link rel="stylesheet" href="../assets/css/reasignar.css">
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

        <div class="reasignar">
        <header class="pagina-cab">
            <h2 class="fw-bold">Reasignación de citas</h2>
            <p class="texto-suave">
                Las citas de un médico ausente se proponen a otro médico <strong>de la misma especialidad</strong> con ese horario libre.
                La cita <strong>no cambia de médico hasta que el receptor la acepta</strong>; la fecha y la hora no cambian.
            </p>
        </header>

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

        $respuestas        = $respuestas ?? [];
        $ausenciasVigentes = $ausenciasVigentes ?? [];
        $notificaciones    = $notificaciones ?? [];
        $nPend      = count(array_filter($respuestas, function ($r) { return $r['estado'] === 'pendiente_respuesta'; }));
        $sinLeer    = count(array_filter($notificaciones, function ($n) { return !(int)$n['leida']; }));
        $totalAvisos = count($notificaciones);
        $nAus       = count($ausenciasVigentes);
        $iconoTipo  = ['exito' => 'bi-check-circle-fill text-success', 'advertencia' => 'bi-exclamation-triangle-fill text-warning',
                       'peligro' => 'bi-x-circle-fill text-danger', 'info' => 'bi-info-circle-fill text-info'];

        // Pestaña que se abre primero
        $esManual = isset($_GET['manual']) && (string)$_GET['manual'] === '1';
        $tabsValidas = ['respuestas', 'ausencias', 'citas', 'avisos'];
        $tab = $_GET['tab'] ?? '';
        if (!in_array($tab, $tabsValidas, true)) {
            if ($ausencia || $origenId > 0 || $esManual) { $tab = 'citas'; }
            elseif ($nPend || $sinLeer)                  { $tab = 'respuestas'; }
            elseif ($nAus)                               { $tab = 'ausencias'; }
            else                                         { $tab = 'respuestas'; }
        }
        ?>

        <!-- Botones de sección -->
        <div class="rs-tabs" role="tablist" aria-label="Secciones de reasignación">
            <button type="button" class="rs-tab <?= $tab === 'respuestas' ? 'active' : '' ?>" id="tab-respuestas" role="tab"
                    data-bs-toggle="tab" data-bs-target="#pane-respuestas" aria-controls="pane-respuestas" aria-selected="<?= $tab === 'respuestas' ? 'true' : 'false' ?>">
                <i class="bi bi-chat-left-text"></i> Respuestas de los médicos
                <?php if ($nPend): ?><span class="rs-count alerta" title="Esperando respuesta"><?= $nPend ?></span><?php endif; ?>
            </button>
            <button type="button" class="rs-tab <?= $tab === 'ausencias' ? 'active' : '' ?>" id="tab-ausencias" role="tab"
                    data-bs-toggle="tab" data-bs-target="#pane-ausencias" aria-controls="pane-ausencias" aria-selected="<?= $tab === 'ausencias' ? 'true' : 'false' ?>">
                <i class="bi bi-calendar-x"></i> Ausencias aprobadas
                <?php if ($nAus): ?><span class="rs-count"><?= $nAus ?></span><?php endif; ?>
            </button>
            <button type="button" class="rs-tab <?= $tab === 'citas' ? 'active' : '' ?>" id="tab-citas" role="tab"
                    data-bs-toggle="tab" data-bs-target="#pane-citas" aria-controls="pane-citas" aria-selected="<?= $tab === 'citas' ? 'true' : 'false' ?>">
                <i class="bi bi-calendar-check"></i> Citas por reasignar
                <?php if (($ausencia || $origenId > 0) && $citas): ?><span class="rs-count"><?= count($citas) ?></span><?php endif; ?>
            </button>
            <button type="button" class="rs-tab <?= $tab === 'avisos' ? 'active' : '' ?>" id="tab-avisos" role="tab"
                    data-bs-toggle="tab" data-bs-target="#pane-avisos" aria-controls="pane-avisos" aria-selected="<?= $tab === 'avisos' ? 'true' : 'false' ?>">
                <i class="bi bi-bell"></i> Avisos
                <?php if ($sinLeer): ?><span class="rs-count nuevo" title="Sin leer"><?= $sinLeer ?></span>
                <?php elseif ($totalAvisos): ?><span class="rs-count"><?= $totalAvisos ?></span><?php endif; ?>
            </button>
        </div>

        <div class="tab-content">

        <!-- ============ Respuestas de los médicos ============ -->
        <div class="tab-pane fade <?= $tab === 'respuestas' ? 'show active' : '' ?>" id="pane-respuestas" role="tabpanel" aria-labelledby="tab-respuestas" tabindex="0">
            <div class="card">
                <div class="card-header"><i class="bi bi-chat-left-text"></i>Respuestas de los médicos
                    <?php if ($nPend): ?><span class="badge bg-warning text-dark"><?= $nPend ?> esperando respuesta</span><?php endif; ?>
                </div>
                <div class="card-body">
                <?php if (empty($respuestas)): ?>
                    <p class="vacio"><i class="bi bi-inbox"></i>Todavía no se envió ninguna solicitud de reasignación.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table tabla-oscura table-hover align-middle mb-0">
                        <thead><tr>
                            <th>Cita</th><th>Médico ausente y reemplazo</th><th>Estado y respuesta</th><th class="col-accion"><span class="visually-hidden">Acciones</span></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($respuestas as $r):
                            [$bg, $txt] = $etiquetaSol[$r['estado']] ?? ['secondary', $r['estado']];
                            $volverA = !empty($r['ausencia_id']) ? 'ausencia=' . (int)$r['ausencia_id'] : 'origen=' . (int)$r['medico_origen_id'];
                        ?>
                            <tr>
                                <td>
                                    <span class="dato-1"><?= $h($r['pac_nombre'] . ' ' . $r['pac_apellido']) ?></span>
                                    <span class="dato-2"><i class="bi bi-calendar3"></i><?= $h(date('d/m/Y', strtotime($r['fecha']))) ?> · <?= $h(substr($r['hora'], 0, 5)) ?></span>
                                </td>
                                <td class="traspaso">
                                    <span class="dato-1">Dr(a). <?= $h($r['ori_nombre'] . ' ' . $r['ori_apellido']) ?></span>
                                    <span class="dato-2"><?= $h($r['especialidad']) ?></span>
                                    <span class="hacia"><i class="bi bi-arrow-return-right"></i><span>Dr(a). <?= $h($r['des_nombre'] . ' ' . $r['des_apellido']) ?></span></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $bg ?>"><?= $h($txt) ?></span>
                                    <?php if ($r['estado'] === 'rechazada'): ?>
                                        <div class="respuesta rechazo">«<?= $h($r['justificacion']) ?>»</div>
                                    <?php elseif ($r['estado'] === 'aceptada'): ?>
                                        <div class="respuesta">Aceptada el <?= $h(date('d/m/Y H:i', strtotime((string)$r['respondido_en']))) ?>.
                                            Ahora con Dr(a). <?= $h($r['des_nombre'] . ' ' . $r['des_apellido']) ?>.</div>
                                    <?php elseif ($r['estado'] === 'cancelada'): ?>
                                        <div class="respuesta neutra"><?= $h($r['justificacion'] ?: '—') ?></div>
                                    <?php else: ?>
                                        <div class="respuesta neutra">Sin respuesta todavía</div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-accion">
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
                </div>
            </div>
        </div>

        <!-- ============ Ausencias aprobadas ============ -->
        <div class="tab-pane fade <?= $tab === 'ausencias' ? 'show active' : '' ?>" id="pane-ausencias" role="tabpanel" aria-labelledby="tab-ausencias" tabindex="0">
            <div class="card">
                <div class="card-header"><i class="bi bi-calendar-x"></i>Ausencias aprobadas</div>
                <div class="card-body">
                <?php if (empty($ausenciasVigentes)): ?>
                    <p class="vacio"><i class="bi bi-calendar2-check"></i>No hay ausencias aprobadas pendientes de reasignar. Si necesitas reasignar citas de un médico sin ausencia registrada, usa la sección «Citas por reasignar».</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table tabla-oscura table-hover align-middle mb-0">
                        <thead><tr><th>Médico</th><th>Especialidad</th><th>Fechas</th><th>Citas conservadas</th><th class="col-accion"><span class="visually-hidden">Acciones</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($ausenciasVigentes as $a): ?>
                            <tr class="<?= (int)$a['id'] === (int)$ausenciaId ? 'fila-activa' : '' ?>">
                                <td>Dr(a). <?= $h($a['nombre'] . ' ' . $a['apellido']) ?></td>
                                <td><?= $h($a['especialidad']) ?></td>
                                <td><?= $h(date('d/m/Y', strtotime($a['fecha_inicio']))) ?><?= $a['fecha_fin'] !== $a['fecha_inicio'] ? ' → ' . $h(date('d/m/Y', strtotime($a['fecha_fin']))) : '' ?></td>
                                <td><?= (int)$a['citas'] ?></td>
                                <td class="col-accion"><a class="btn btn-sm btn-primary" href="index.php?controller=admin&action=reasignar&ausencia=<?= (int)$a['id'] ?>">Reasignar citas</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="texto-suave small mb-0 mt-3">
                    Elige una ausencia y pulsa <strong>Reasignar citas</strong>. Para un médico sin ausencia registrada
                    (por ejemplo, si deja la institución) usa la consulta manual en
                    <a href="index.php?controller=admin&action=reasignar&manual=1">Citas por reasignar</a>.
                </p>
                <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ============ Citas por reasignar ============ -->
        <div class="tab-pane fade <?= $tab === 'citas' ? 'show active' : '' ?>" id="pane-citas" role="tabpanel" aria-labelledby="tab-citas" tabindex="0">
            <?php if (!$ausencia): ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-funnel"></i>¿De quién son las citas?</div>
                <div class="card-body">
                    <p class="texto-suave small mb-3">
                        <?php if ($nAus): ?>
                            Para una ausencia aprobada usa el botón <strong>Reasignar citas</strong> en «Ausencias aprobadas».
                            Para un médico sin ausencia registrada (por ejemplo, si deja la institución) consulta sus citas futuras aquí.
                        <?php else: ?>
                            No hay ausencias aprobadas pendientes. Puedes consultar manualmente las citas futuras de un médico.
                        <?php endif; ?>
                    </p>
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
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-calendar-check"></i>
                    <?php if ($ausencia): ?>
                        <span>Citas de Dr(a). <?= $h($ausencia['nombre'] . ' ' . $ausencia['apellido']) ?></span>
                        <span class="chip"><?= $h($ausencia['especialidad']) ?></span>
                        <span class="chip"><i class="bi bi-calendar3"></i><?= $h(date('d/m/Y', strtotime($ausencia['fecha_inicio']))) ?><?= $ausencia['fecha_fin'] !== $ausencia['fecha_inicio'] ? ' → ' . $h(date('d/m/Y', strtotime($ausencia['fecha_fin']))) : '' ?></span>
                        <a class="enlace-aparte" href="index.php?controller=admin&action=reasignar&tab=ausencias">Volver a ausencias</a>
                    <?php else: ?>
                        <span>Citas por reasignar</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($ausencia): ?>
                        <p class="texto-suave small mb-3">Los datos se tomaron de la solicitud de ausencia; solo falta elegir los reemplazos.</p>
                    <?php endif; ?>
                    <?php if (!$citas): ?>
                        <p class="vacio"><i class="bi bi-check2-circle"></i>No hay citas pendientes o confirmadas para reasignar en este caso.</p>
                    <?php else: ?>
                    <form method="POST" action="index.php?controller=admin&action=reasignar"
                      onsubmit="return confirm('¿Enviar las solicitudes seleccionadas? Cada médico deberá aceptarlas.');">
                    <input type="hidden" name="accion" value="enviar">
                    <input type="hidden" name="origen" value="<?= (int)$origenId ?>">
                    <input type="hidden" name="ausencia" value="<?= (int)$ausenciaId ?>">
                    <input type="hidden" name="desde" value="<?= $h($desde) ?>">
                    <input type="hidden" name="hasta" value="<?= $h($hasta) ?>">
                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle mb-0">
                            <thead><tr><th>Fecha</th><th>Hora</th><th>Paciente</th><th>Motivo</th><th>Estado del proceso</th><th>Reemplazo propuesto</th></tr></thead>
                            <tbody>
                            <?php foreach ($citas as $c):
                                [$bg, $txt] = $etiquetaProceso[$c['proceso']] ?? ['secondary', $c['proceso']]; ?>
                                <tr>
                                    <td class="text-nowrap"><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td class="text-nowrap"><?= $h(substr($c['hora'], 0, 5)) ?></td>
                                    <td class="dato-1"><?= $h($c['nombre'] . ' ' . $c['apellido']) ?></td>
                                    <td><?= $h($c['motivo'] ?: '—') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $bg ?>"><?= $h($txt) ?></span>
                                        <?php if ($c['intentos'] > 1): ?><small class="dato-2"><?= (int)$c['intentos'] ?> intentos</small><?php endif; ?>
                                        <?php if ($c['proceso'] === 'pendiente_nuevo_reemplazo' && $c['ultimo']): ?>
                                            <small class="dato-2">Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?> rechazó: «<?= $h($c['ultimo']['justificacion']) ?>»</small>
                                        <?php elseif ($c['proceso'] === 'pendiente_respuesta' && $c['ultimo']): ?>
                                            <small class="dato-2">Enviada a Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?></small>
                                        <?php elseif ($c['proceso'] === 'aceptada' && $c['ultimo']): ?>
                                            <small class="dato-2">Ahora con Dr(a). <?= $h($c['ultimo']['des_nombre'] . ' ' . $c['ultimo']['des_apellido']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width:250px">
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
                    <div class="envio-pie">
                        <p class="nota-ayuda">
                            <i class="bi bi-info-circle"></i>
                            <span>Solo aparecen médicos de la misma especialidad, habilitados, que atienden en ese día y hora y sin otra cita ni solicitud en ese horario.
                            La disponibilidad se vuelve a comprobar en el servidor al enviar. Las citas sin reemplazo debe reprogramarlas recepción.</span>
                        </p>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Enviar solicitudes</button>
                    </div>
                </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ============ Avisos ============ -->
        <div class="tab-pane fade <?= $tab === 'avisos' ? 'show active' : '' ?>" id="pane-avisos" role="tabpanel" aria-labelledby="tab-avisos" tabindex="0">
            <div class="card">
                <div class="card-header"><i class="bi bi-bell"></i>Avisos recientes
                    <?php if ($sinLeer): ?><span class="badge rounded-pill bg-danger"><?= $sinLeer ?> nueva(s)</span><?php endif; ?>
                    <?php if ($sinLeer): ?>
                    <form method="POST" action="index.php?controller=admin&action=marcarNotificaciones" class="m-0 ms-auto">
                        <button type="submit" class="btn btn-sm btn-outline-light"><i class="bi bi-check2-all"></i> Marcar como leídos</button>
                    </form>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                <?php if (empty($notificaciones)): ?>
                    <p class="vacio"><i class="bi bi-bell-slash"></i>No hay avisos recientes.</p>
                <?php else: ?>
                    <?php foreach ($notificaciones as $idx => $n): ?>
                        <div class="aviso-item <?= (int)$n['leida'] ? 'opacity-75' : '' ?>">
                            <i class="bi <?= $iconoTipo[$n['tipo']] ?? $iconoTipo['info'] ?>"></i>
                            <div class="flex-grow-1">
                                <div class="t"><?= $h($n['titulo']) ?><?php if (!(int)$n['leida']): ?> <span class="badge bg-danger ms-1">Nueva</span><?php endif; ?></div>
                                <div class="m"><?= $h($n['mensaje']) ?></div>
                                <div class="f"><?= date('d/m/Y H:i', strtotime($n['creado_en'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                </div>
            </div>
        </div>

        </div><!-- /.tab-content -->
        </div><!-- /.reasignar -->
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
