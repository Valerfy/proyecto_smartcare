<?php
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes de horario - SMARTCARE CNS</title>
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

        <h2 class="fw-bold text-white mb-1">Solicitudes de horario / ausencia</h2>
        <p class="texto-suave mb-4">Revisa, aprueba o rechaza las peticiones de los médicos.</p>

        <?php if ($ok): ?>
            <div class="alert alert-success"><?= $h($ok) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $h($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($solicitudes)): ?>
                    <p class="texto-suave p-4 mb-0">No hay solicitudes por el momento.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Médico</th>
                                    <th>Tipo</th>
                                    <th>Fechas</th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                    <th>Citas afectadas</th>
                                    <th class="text-end pe-3">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($solicitudes as $s): ?>
                                    <tr>
                                        <td class="ps-3"><?= $h($s['medico']) ?></td>
                                        <td>
                                            <?= $s['tipo'] === 'ausencia' ? 'Ausencia' : 'Cambio horario' ?>
                                            <?php if (!empty($s['urgente'])): ?>
                                                <span class="badge bg-danger">Urgente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $h($s['fecha_inicio']) ?>
                                            <?= ($s['fecha_fin'] && $s['fecha_fin'] !== $s['fecha_inicio']) ? ' → '.$h($s['fecha_fin']) : '' ?>
                                        </td>
                                        <td>
                                            <?= $h(SolicitudHorarioModel::CATEGORIAS[$s['categoria']] ?? $s['categoria']) ?>
                                            <?php if (!empty($s['detalle'])): ?>
                                                <br><small class="text-muted"><?= $h($s['detalle']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $badge = match($s['estado']) {
                                                'pendiente' => 'warning',
                                                'aprobada'  => 'success',
                                                'rechazada' => 'danger',
                                                default     => 'secondary'
                                            };
                                            ?>
                                            <span class="badge bg-<?= $badge ?>"><?= $h($s['estado']) ?></span>
                                            <?php if (!empty($s['respuesta'])): ?><small class="d-block text-muted"><?= $h($s['respuesta']) ?></small><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($s['afectadas'])): ?>
                                                <span class="badge bg-info"><?= count($s['afectadas']) ?> cita(s)</span>
                                                <?php if ($s['estado'] === 'aprobada'): ?>
                                                    <small class="d-block text-muted">conservadas, pendientes de reasignar</small>
                                                <?php endif; ?>
                                                <details class="small mt-1"><summary>Ver</summary>
                                                    <?php foreach ($s['afectadas'] as $c): ?>
                                                        <div><?= $h(date('d/m/Y', strtotime($c['fecha']))) ?> <?= $h(substr($c['hora'], 0, 5)) ?></div>
                                                    <?php endforeach; ?>
                                                </details>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <?php if ($s['estado'] === 'pendiente'): ?>
                                                <form method="POST" action="index.php?controller=admin&action=resolverSolicitud" class="d-inline-flex flex-column gap-1 align-items-end">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="text" name="respuesta" class="form-control form-control-sm" maxlength="255"
                                                           placeholder="Motivo (obligatorio al rechazar)" style="min-width:210px">
                                                    <span>
                                                        <button name="decision" value="aprobar" class="btn btn-sm btn-success"
                                                                onclick="return confirm('¿Aprobar? El horario del médico quedará INACTIVO en esas fechas.')">Aprobar</button>
                                                        <button name="decision" value="rechazar" class="btn btn-sm btn-outline-danger"
                                                                onclick="var f=this.form.respuesta; if(f.value.trim().length<5){alert('Escribe el motivo del rechazo (mínimo 5 caracteres).'); f.focus(); return false;} return confirm('¿Rechazar esta solicitud?')">Rechazar</button>
                                                    </span>
                                                </form>
                                            <?php elseif ($s['estado'] === 'aprobada' && $s['tipo'] === 'ausencia'): ?>
                                                <a class="btn btn-sm btn-primary"
                                                   href="index.php?controller=admin&action=reasignar&ausencia=<?= (int)$s['id'] ?>">
                                                    <i class="bi bi-arrow-left-right"></i> Reasignar citas
                                                </a>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>