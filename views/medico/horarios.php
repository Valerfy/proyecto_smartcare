<?php
// Mis horarios y ausencias (médico).
// Variables del controlador: $horarios, $solicitudes, $ausenciasVigentes, $avanceReasig, $error, $ok, $old, $dias, $medico, $foto
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$meses = [1=>'ene',2=>'feb',3=>'mar',4=>'abr',5=>'may',6=>'jun',7=>'jul',8=>'ago',9=>'sep',10=>'oct',11=>'nov',12=>'dic'];
$fmt = function (?string $f): string { return $f ? date('d/m/Y', strtotime($f)) : '—'; };
$corta = function (string $f) use ($meses): string {          // «7 dic» (con año si no es el actual)
    $t = strtotime($f);
    return (int)date('j', $t) . ' ' . $meses[(int)date('n', $t)] . (date('Y', $t) !== date('Y') ? ' ' . date('Y', $t) : '');
};

$permitirCambio = SolicitudHorarioModel::PERMITIR_CAMBIO_HORARIO;
$hoy        = date('Y-m-d');
$minAviso   = date('Y-m-d', strtotime('+' . SolicitudHorarioModel::MIN_DIAS_AUSENCIA . ' days'));
$minCambio  = date('Y-m-d', strtotime('+' . SolicitudHorarioModel::MIN_DIAS_CAMBIO . ' days'));
$maxDias    = SolicitudHorarioModel::MAX_DIAS_AUSENCIA;

// Si el servidor rechazó el envío, se reabre el formulario con lo que el médico había escrito y el motivo del error.
$old = is_array($old ?? null) ? $old : [];
$tipoOld = $old['tipo'] ?? '';
$abrir = '';
if ($error && $tipoOld === 'ausencia')                              $abrir = 'modalAusencia';
elseif ($error && $tipoOld === 'cambio_horario' && $permitirCambio) $abrir = 'modalCambio';
$val = fn(string $k): string => $h($old[$k] ?? '');

$nombres  = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];
$abrevia  = [1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'];

// ---- Semana: bloques por día y turno, horas totales ----
$semana = []; $minutos = 0;
for ($d = 1; $d <= 7; $d++) $semana[$d] = ['manana' => [], 'tarde' => []];
foreach ($horarios as $bq) {
    $ini = substr((string)$bq['hora_inicio'], 0, 5); $fin = substr((string)$bq['hora_fin'], 0, 5);
    $semana[(int)$bq['dia_semana']][$ini < '13:00' ? 'manana' : 'tarde'][] = "$ini – $fin";
    $minutos += max(0, (strtotime("1970-01-01 $fin") - strtotime("1970-01-01 $ini")) / 60);
}
$diasActivos = count(array_filter($semana, fn($x) => $x['manana'] || $x['tarde']));
$horasSemana = rtrim(rtrim(number_format($minutos / 60, 1, '.', ''), '0'), '.');
$hoyN = (int)date('N');

// ---- Estado de hoy y datos del encabezado ----
$ausenteHoy = false;
foreach ($ausenciasVigentes as $a) if ($a['fecha_inicio'] <= $hoy && $a['fecha_fin'] >= $hoy) { $ausenteHoy = true; break; }
$enRevision = count(array_filter($solicitudes, fn($x) => $x['estado'] === 'pendiente'));

$estSol = [   // estado => [clase, icono, texto]
    'pendiente' => ['pendiente', 'bi-hourglass-split',  'En revisión'],
    'aprobada'  => ['aprobada',  'bi-check-circle-fill','Aprobada'],
    'rechazada' => ['rechazada', 'bi-x-circle-fill',    'Rechazada'],
    'cancelada' => ['cancelada', 'bi-slash-circle',     'Cancelada'],
];
?>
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
                <h5 class="mb-0 fw-bold">Mis horarios y ausencias</h5>
            </div>
        </nav>

        <div class="p-4">
          <div class="hz-wrap">
            <?php include __DIR__ . '/../components/volver.php'; ?>

            <?php if ($ok): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-1"></i> <?= $h($ok) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>
            <?php if ($error && $abrir === ''): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $h($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <!-- ===== Encabezado ===== -->
            <section class="hz-hero">
                <div class="hz-hero-texto">
                    <span class="hz-estado <?= $ausenteHoy ? 'ausente' : 'activo' ?>">
                        <i class="bi <?= $ausenteHoy ? 'bi-moon-stars-fill' : 'bi-circle-fill' ?>"></i>
                        <?= $ausenteHoy ? 'Hoy estás ausente' : 'Atendiendo con normalidad' ?>
                    </span>
                    <h2>¿Vas a faltar algún día?</h2>
                    <p>Avísalo aquí. Administración revisa tu solicitud y tus citas de esos días se pasan a otro médico de tu especialidad: <strong>ninguna se cancela</strong>.</p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <button type="button" class="hz-cta" data-bs-toggle="modal" data-bs-target="#modalAusencia">
                            <i class="bi bi-calendar-plus"></i> Informar una ausencia
                        </button>
                        <?php if ($permitirCambio): ?>
                        <button type="button" class="hz-cta secundario" data-bs-toggle="modal" data-bs-target="#modalCambio">
                            <i class="bi bi-arrow-repeat"></i> Cambiar mi horario semanal
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php if (!$permitirCambio): ?>
                        <p class="hz-nota"><i class="bi bi-info-circle"></i> Tu horario semanal lo define administración; para un cambio permanente, comunícate con ellos.</p>
                    <?php endif; ?>
                </div>
                <div class="hz-datos">
                    <div class="hz-dato"><b><?= (int)$diasActivos ?></b><span>días de atención</span></div>
                    <div class="hz-dato"><b><?= $h($horasSemana !== '' ? $horasSemana : '0') ?></b><span>horas por semana</span></div>
                    <div class="hz-dato <?= $enRevision ? 'resalta' : '' ?>"><b><?= (int)$enRevision ?></b><span>en revisión</span></div>
                </div>
            </section>

            <!-- ===== Mi semana ===== -->
            <section class="hz-seccion">
                <h3 class="hz-titulo"><i class="bi bi-calendar-week"></i> Mi semana</h3>
                <?php if (!$horarios): ?>
                    <p class="text-muted mb-0">Aún no tienes bloques de horario registrados.</p>
                <?php else: ?>
                <div class="hz-semana">
                    <?php foreach ($semana as $d => $t): $activo = $t['manana'] || $t['tarde']; ?>
                        <div class="hz-dia <?= $activo ? '' : 'libre' ?> <?= $d === $hoyN ? 'hoy' : '' ?>">
                            <div class="hz-dia-cab">
                                <span><?= $h($abrevia[$d]) ?></span>
                                <?php if ($d === $hoyN): ?><em>hoy</em><?php endif; ?>
                            </div>
                            <div class="hz-turno manana <?= $t['manana'] ? '' : 'vacio' ?>">
                                <i class="bi bi-sunrise"></i>
                                <span><?= $t['manana'] ? $h(implode(' · ', $t['manana'])) : 'Libre' ?></span>
                            </div>
                            <div class="hz-turno tarde <?= $t['tarde'] ? '' : 'vacio' ?>">
                                <i class="bi bi-sunset"></i>
                                <span><?= $t['tarde'] ? $h(implode(' · ', $t['tarde'])) : 'Libre' ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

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
                <!-- ===== Ausencias aprobadas ===== -->
                <div class="col-xl-6">
                    <section class="hz-seccion h-100">
                        <h3 class="hz-titulo"><i class="bi bi-calendar-x"></i> Mis próximas ausencias</h3>
                        <?php if (empty($ausenciasVigentes)): ?>
                            <div class="hz-vacio"><i class="bi bi-sun"></i><p>Sin ausencias a la vista.<br><small>Tu horario semanal está activo.</small></p></div>
                        <?php else: ?>
                            <div class="hz-lista">
                            <?php foreach ($ausenciasVigentes as $a):
                                $av       = $avanceReasig[(int)$a['id']] ?? ['aceptadas' => 0, 'en_espera' => 0];
                                $conserv  = (int)$a['citas_conservadas'];
                                $espera   = min((int)$av['en_espera'], $conserv);
                                $sinReemp = max(0, $conserv - $espera);
                                $reasig   = (int)$av['aceptadas'];
                                $total    = $conserv + $reasig;
                                $pct      = $total ? (int)round($reasig / $total * 100) : 0;
                                $nDias    = (int)((strtotime($a['fecha_fin']) - strtotime($a['fecha_inicio'])) / 86400) + 1;
                                $enCurso  = $a['fecha_inicio'] <= $hoy && $a['fecha_fin'] >= $hoy;
                            ?>
                                <article class="hz-aus <?= $enCurso ? 'en-curso' : '' ?>">
                                    <div class="hz-aus-fecha">
                                        <b><?= (int)date('j', strtotime($a['fecha_inicio'])) ?></b>
                                        <span><?= $h($meses[(int)date('n', strtotime($a['fecha_inicio']))]) ?></span>
                                    </div>
                                    <div class="hz-aus-cuerpo">
                                        <div class="hz-aus-linea">
                                            <strong><?= $h($corta($a['fecha_inicio'])) ?><?= $a['fecha_fin'] !== $a['fecha_inicio'] ? ' → ' . $h($corta($a['fecha_fin'])) : '' ?></strong>
                                            <span class="hz-chip gris"><?= $nDias ?> <?= $nDias === 1 ? 'día' : 'días' ?></span>
                                            <?= $enCurso ? '<span class="hz-chip rojo">En curso</span>' : '<span class="hz-chip rojo suave">Inactivo esos días</span>' ?>
                                        </div>
                                        <?php if ($total === 0): ?>
                                            <p class="hz-aus-sub">No tenías citas en esas fechas.</p>
                                        <?php else: ?>
                                            <p class="hz-aus-sub"><?= $reasig ?> de <?= $total ?> <?= $total === 1 ? 'cita ya tiene' : 'citas ya tienen' ?> reemplazo</p>
                                            <div class="hz-barra" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $pct ?>%"></i></div>
                                            <ul class="hz-leyenda">
                                                <?php if ($reasig > 0): ?><li><i class="bi bi-check-circle-fill ok"></i> <?= $reasig ?> la(s) atiende otro médico</li><?php endif; ?>
                                                <?php if ($espera > 0): ?><li><i class="bi bi-hourglass-split espera"></i> <?= $espera ?> esperando que un colega acepte</li><?php endif; ?>
                                                <?php if ($sinReemp > 0): ?><li><i class="bi bi-person-dash pend"></i> <?= $sinReemp ?> sin reemplazo todavía (administración lo elegirá)</li><?php endif; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
<<<<<<< HEAD
                                </article>
                            <?php endforeach; ?>
                            </div>
                            <p class="hz-pie">Solo esas fechas quedan inactivas; el resto de tu horario no cambia.</p>
                        <?php endif; ?>
                    </section>
=======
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
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
                </div>

                <!-- ===== Mis solicitudes ===== -->
                <div class="col-xl-6">
                    <section class="hz-seccion h-100">
                        <h3 class="hz-titulo"><i class="bi bi-chat-square-text"></i> Mis solicitudes</h3>
                        <?php if (empty($solicitudes)): ?>
                            <div class="hz-vacio"><i class="bi bi-inbox"></i><p>Todavía no has enviado ninguna solicitud.</p></div>
                        <?php else: ?>
                            <div class="hz-lista">
                            <?php foreach ($solicitudes as $s):
                                [$clase, $icono, $txtEstado] = $estSol[$s['estado']] ?? ['cancelada', 'bi-slash-circle', ucfirst((string)$s['estado'])];
                                $esAus = $s['tipo'] === 'ausencia';
                            ?>
                                <article class="hz-sol est-<?= $clase ?>">
                                    <div class="hz-sol-icono"><i class="bi <?= $icono ?>"></i></div>
                                    <div class="hz-sol-cuerpo">
                                        <div class="hz-sol-cab">
                                            <strong><?= $esAus ? 'Ausencia' : 'Cambio de horario' ?></strong>
                                            <?php if (!empty($s['urgente'])): ?><span class="hz-chip rojo">Urgente</span><?php endif; ?>
                                            <span class="hz-chip est"><?= $h($txtEstado) ?></span>
                                        </div>
                                        <div class="hz-sol-fechas">
                                            <?php if ($esAus): ?>
                                                <?= $h($corta($s['fecha_inicio'])) ?><?= $s['fecha_fin'] !== $s['fecha_inicio'] ? ' → ' . $h($corta($s['fecha_fin'])) : '' ?>
                                            <?php else: ?>
                                                <?= $h($nombres[(int)$s['dia_semana']] ?? '') ?> <?= $h(substr((string)$s['hora_inicio'], 0, 5)) ?>–<?= $h(substr((string)$s['hora_fin'], 0, 5)) ?>
                                            <?php endif; ?>
                                            <span class="sep">·</span> <?= $h(SolicitudHorarioModel::CATEGORIAS[$s['categoria']] ?? $s['categoria']) ?>
                                        </div>
                                        <?php if (!empty($s['respuesta'])): ?>
                                            <div class="hz-respuesta"><i class="bi bi-chat-left-quote"></i><span><b>Administración:</b> <?= $h($s['respuesta']) ?></span></div>
                                        <?php elseif ($s['estado'] === 'pendiente'): ?>
                                            <div class="hz-sol-espera">Esperando la respuesta de administración…</div>
                                        <?php endif; ?>
                                        <div class="hz-sol-pie">
                                            <small>Enviada el <?= $h(date('d/m/Y H:i', strtotime((string)$s['creado_en']))) ?></small>
                                            <?php if ($s['estado'] === 'pendiente'): ?>
                                                <form method="POST" action="index.php?controller=medico&action=cancelarSolicitud" class="d-inline"
                                                      onsubmit="return confirm('¿Cancelar esta solicitud?')">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-danger py-0">Cancelar</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
          </div>
        </div>
    </div>
</div>

<!-- ============ Formulario: Informar ausencia ============ -->
<div class="modal fade" id="modalAusencia" tabindex="-1" aria-labelledby="tituloAusencia" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?controller=medico&action=crearSolicitud" class="modal-content" id="formAusencia"
              data-hoy="<?= $h($hoy) ?>" data-min-aviso="<?= $h($minAviso) ?>" data-max-dias="<?= (int)$maxDias ?>">
            <input type="hidden" name="tipo" value="ausencia">
            <div class="modal-header modal-ausencia">
                <h5 class="modal-title" id="tituloAusencia"><i class="bi bi-calendar-x me-2"></i>Informar una ausencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?php if ($error && $abrir === 'modalAusencia'): ?>
                    <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= $h($error) ?></div>
                <?php endif; ?>
                <p class="small text-muted">Dinos qué días no podrás atender. <strong>Tus citas de esos días no se cancelan:</strong> administración se las propondrá a otro médico de tu especialidad.</p>

                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="aus_desde">Desde</label>
                        <input type="date" id="aus_desde" name="fecha_inicio" class="form-control" min="<?= $h($minAviso) ?>" value="<?= $val('fecha_inicio') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="aus_hasta">Hasta</label>
                        <input type="date" id="aus_hasta" name="fecha_fin" class="form-control" min="<?= $h($minAviso) ?>" value="<?= $val('fecha_fin') ?>" required>
                    </div>
                    <div class="col-12"><div class="form-text mt-0" id="aus_duracion">Máximo <?= (int)$maxDias ?> días seguidos.</div></div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" for="aus_motivo">Motivo</label>
                        <select id="aus_motivo" name="categoria" class="form-select" required>
                            <option value="">Seleccione…</option>
                            <?php foreach (SolicitudHorarioModel::CATEGORIAS as $k => $v): ?>
                                <option value="<?= $h($k) ?>" <?= ($old['categoria'] ?? '') === $k ? 'selected' : '' ?>><?= $h($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="aus_detalle">Detalle <span class="text-muted fw-normal" id="aus_detalle_op">(opcional)</span></label>
                        <textarea id="aus_detalle" name="detalle" class="form-control" rows="2" minlength="10" maxlength="255"
                                  placeholder="Breve explicación (mínimo 10 letras). No escribas diagnósticos personales."><?= $val('detalle') ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="urgente" value="1" id="aus_urgente" <?= !empty($old['urgente']) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="aus_urgente">Es urgente (emergencia o enfermedad)</label>
                            <div class="form-text mt-0">Márcalo solo si no alcanzas a avisar con <?= (int)SolicitudHorarioModel::MIN_DIAS_AUSENCIA ?> días de anticipación. Pide explicar el detalle.</div>
                        </div>
                    </div>
                </div>

                <div class="aviso-solicitud mt-3">
                    <i class="bi bi-shield-check"></i>
                    <span>Tu horario solo quedará inactivo en esas fechas <strong>cuando administración apruebe</strong>. Mientras esté en revisión, o si se rechaza, nada cambia.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning fw-semibold"><i class="bi bi-send me-1"></i>Enviar solicitud</button>
            </div>
        </form>
    </div>
</div>

<?php if ($permitirCambio): ?>
<!-- ============ Formulario: Cambiar horario semanal ============ -->
<div class="modal fade" id="modalCambio" tabindex="-1" aria-labelledby="tituloCambio" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?controller=medico&action=crearSolicitud" class="modal-content">
            <input type="hidden" name="tipo" value="cambio_horario">
            <div class="modal-header modal-cambio">
                <h5 class="modal-title" id="tituloCambio"><i class="bi bi-arrow-repeat me-2"></i>Cambiar mi horario semanal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?php if ($error && $abrir === 'modalCambio'): ?>
                    <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= $h($error) ?></div>
                <?php endif; ?>
                <p class="small text-muted">El nuevo bloque <strong>reemplaza todo tu horario de ese día</strong> (mañana y tarde).</p>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="cam_dia">Día de la semana</label>
                        <select id="cam_dia" name="dia_semana" class="form-select" required>
                            <?php foreach ($dias as $n => $d): ?>
                                <option value="<?= (int)$n ?>" <?= (int)($old['dia_semana'] ?? 0) === (int)$n ? 'selected' : '' ?>><?= $h($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="cam_hi">Hora de inicio</label>
                        <input type="time" id="cam_hi" name="hora_inicio" class="form-control" step="1800" min="06:00" max="22:00" value="<?= $val('hora_inicio') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="cam_hf">Hora de fin</label>
                        <input type="time" id="cam_hf" name="hora_fin" class="form-control" step="1800" min="06:00" max="22:00" value="<?= $val('hora_fin') ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="cam_desde">Fecha en que lo necesitas</label>
                        <input type="date" id="cam_desde" name="fecha_inicio" class="form-control" min="<?= $h($minCambio) ?>" value="<?= $val('fecha_inicio') ?>" required>
                        <div class="form-text">Avisa con <?= (int)SolicitudHorarioModel::MIN_DIAS_CAMBIO ?> días de anticipación.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="cam_motivo">Motivo</label>
                        <select id="cam_motivo" name="categoria" class="form-select" required>
                            <option value="">Seleccione…</option>
                            <?php foreach (SolicitudHorarioModel::CATEGORIAS as $k => $v): ?>
                                <option value="<?= $h($k) ?>" <?= ($old['categoria'] ?? '') === $k ? 'selected' : '' ?>><?= $h($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="cam_detalle">Detalle <span class="text-muted fw-normal">(opcional)</span></label>
                        <textarea id="cam_detalle" name="detalle" class="form-control" rows="2" minlength="10" maxlength="255"
                                  placeholder="Explica brevemente el cambio solicitado."><?= $val('detalle') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-send me-1"></i>Solicitar cambio</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
<script>
(function () {
    // Si el servidor rechazó el envío, se vuelve a abrir el formulario correspondiente.
    var abrir = <?= json_encode($abrir) ?>;
    if (abrir && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(document.getElementById(abrir)).show(); }

    var f = document.getElementById('formAusencia');
    if (!f) return;
    var desde = document.getElementById('aus_desde'), hasta = document.getElementById('aus_hasta');
    var urgente = document.getElementById('aus_urgente'), motivo = document.getElementById('aus_motivo');
    var detalle = document.getElementById('aus_detalle'), detOp = document.getElementById('aus_detalle_op');
    var info = document.getElementById('aus_duracion');
    var maxDias = parseInt(f.dataset.maxDias, 10);

    function dias(a, b) { return Math.round((new Date(b + 'T00:00:00') - new Date(a + 'T00:00:00')) / 86400000) + 1; }

    function actualizar() {
        // Con aviso normal la fecha mínima es hoy + 3 días; si es urgente, desde hoy.
        var min = urgente.checked ? f.dataset.hoy : f.dataset.minAviso;
        desde.min = min;
        hasta.min = desde.value && desde.value > min ? desde.value : min;
        // El detalle es obligatorio si es urgente o el motivo es «otro».
        var obligatorio = urgente.checked || motivo.value === 'otro';
        detalle.required = obligatorio;
        detOp.textContent = obligatorio ? '(obligatorio)' : '(opcional)';
        // Duración
        if (desde.value && hasta.value && hasta.value >= desde.value) {
            var n = dias(desde.value, hasta.value);
            info.textContent = 'Serán ' + n + (n === 1 ? ' día.' : ' días.') + (n > maxDias ? ' El máximo es ' + maxDias + '; para más tiempo habla con administración.' : '');
            info.className = 'form-text mt-0' + (n > maxDias ? ' text-danger' : '');
        } else {
            info.textContent = 'Máximo ' + maxDias + ' días seguidos.';
            info.className = 'form-text mt-0';
        }
    }
    [desde, hasta, urgente, motivo].forEach(function (el) { el.addEventListener('change', actualizar); });
    desde.addEventListener('change', function () { if (hasta.value && hasta.value < desde.value) hasta.value = desde.value; actualizar(); });
    actualizar();

    // Evita doble envío
    document.querySelectorAll('.modal form').forEach(function (fm) {
        fm.addEventListener('submit', function () {
            var b = fm.querySelector('button[type=submit]'); if (b) { b.disabled = true; }
        });
    });
})();
</script>
</body>
</html>
