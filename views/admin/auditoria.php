<?php
// Módulo de Auditoría (solo administrador).
// Variables: $userData, $fotoActual, $seccion, $filtros, $eventos, $stats, $tablas, $usuariosAud, $limite
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$valor = function ($v) use ($h): string {
    return $v === null ? '<em class="texto-suave">—</em>' : $h(is_bool($v) ? ($v ? 'sí' : 'no') : $v);
};
$colorOp = ['INSERT' => 'bg-success', 'UPDATE' => 'bg-warning text-dark', 'DELETE' => 'bg-danger'];
$etiquetaOp = ['INSERT' => 'Creación', 'UPDATE' => 'Modificación', 'DELETE' => 'Eliminación'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría - SMARTCARE CNS</title>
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

        <h2 class="fw-bold text-white mb-1">Auditoría del sistema</h2>
        <p class="texto-suave mb-4">
            Bitácora generada <strong>automáticamente por triggers</strong> de la base de datos cada vez que se crea,
            modifica o elimina un usuario, una cita, un historial o una receta. Las contraseñas nunca se registran.
        </p>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><div class="stat-tile"><div class="valor"><?= (int)$stats['total'] ?></div><div class="etiqueta">Eventos registrados</div></div></div>
            <div class="col-6 col-lg-3"><div class="stat-tile"><div class="valor"><?= (int)$stats['inserts'] ?></div><div class="etiqueta">Creaciones (INSERT)</div></div></div>
            <div class="col-6 col-lg-3"><div class="stat-tile"><div class="valor"><?= (int)$stats['updates'] ?></div><div class="etiqueta">Modificaciones (UPDATE)</div></div></div>
            <div class="col-6 col-lg-3"><div class="stat-tile"><div class="valor"><?= (int)$stats['deletes'] ?></div><div class="etiqueta">Eliminaciones (DELETE)</div></div></div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-funnel me-2"></i>Filtros</div>
            <div class="card-body">
                <form method="GET" action="index.php" class="row g-3">
                    <input type="hidden" name="controller" value="admin">
                    <input type="hidden" name="action" value="auditoria">

                    <div class="col-md-3">
                        <label class="form-label texto-suave">Tabla</label>
                        <select name="tabla" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($tablas as $t): ?>
                                <option value="<?= $h($t) ?>" <?= $filtros['tabla'] === $t ? 'selected' : '' ?>><?= $h($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label texto-suave">Operación</label>
                        <select name="operacion" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($etiquetaOp as $op => $txt): ?>
                                <option value="<?= $op ?>" <?= strtoupper($filtros['operacion']) === $op ? 'selected' : '' ?>><?= $txt ?> (<?= $op ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label texto-suave">Realizado por</label>
                        <select name="usuario_id" class="form-select">
                            <option value="">Cualquier usuario</option>
                            <?php foreach ($usuariosAud as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= (int)$filtros['usuario_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= $h($u['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"></div>
                    <div class="col-md-3">
                        <label class="form-label texto-suave">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?= $h($filtros['desde']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label texto-suave">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?= $h($filtros['hasta']) ?>">
                    </div>
                    <div class="col-md-6 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filtrar</button>
                        <a href="index.php?controller=admin&action=auditoria" class="btn btn-secondary">Limpiar</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="text-white mb-0">Eventos recientes</h5>
                    <small class="texto-suave">Mostrando <?= count($eventos) ?> (máximo <?= (int)$limite ?>)</small>
                </div>
                <div class="table-responsive">
                    <table class="table tabla-bd align-middle">
                        <thead>
                            <tr>
                                <th>#</th><th>Fecha y hora</th><th>Usuario</th><th>IP</th>
                                <th>Tabla</th><th>Operación</th><th>Registro</th><th>Cambios</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$eventos): ?>
                            <tr><td colspan="8" class="text-center texto-suave py-4">No hay eventos con esos filtros.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($eventos as $e):
                            $dif = AuditoriaModel::diferencias($e['datos_anteriores'], $e['datos_nuevos'], $e['operacion']); ?>
                            <tr>
                                <td><?= (int)$e['id'] ?></td>
                                <td><?= $h(date('d/m/Y H:i:s', strtotime($e['fecha']))) ?></td>
                                <td>
                                    <?php if ($e['usuario_nombre']): ?>
                                        <?= $h($e['usuario_nombre']) ?>
                                        <small class="texto-suave d-block"><?= $h($e['usuario_rol']) ?></small>
                                    <?php else: ?>
                                        <span class="texto-suave">Sistema / sin sesión</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $e['ip_cliente'] ? $h($e['ip_cliente']) : '<span class="texto-suave">—</span>' ?></td>
                                <td><code><?= $h($e['tabla']) ?></code></td>
                                <td><span class="badge <?= $colorOp[$e['operacion']] ?? 'bg-secondary' ?>"><?= $h($etiquetaOp[$e['operacion']] ?? $e['operacion']) ?></span></td>
                                <td><?= $h($e['registro_id']) ?></td>
                                <td class="cambios">
                                    <details>
                                        <summary>Ver <?= count($dif) ?> campo<?= count($dif) === 1 ? '' : 's' ?></summary>
                                        <table class="table table-sm tabla-bd mb-0">
                                            <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
                                            <tbody>
                                            <?php foreach ($dif as $campo => [$antes, $despues]): ?>
                                                <tr>
                                                    <td><strong><?= $h($campo) ?></strong></td>
                                                    <td class="antes"><?= $valor($antes) ?></td>
                                                    <td class="despues"><?= $valor($despues) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </details>
                                </td>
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
