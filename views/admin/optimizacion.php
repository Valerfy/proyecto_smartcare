<?php
// Módulo de Optimización (solo administrador).
// Variables: $userData, $fotoActual, $seccion, $mensaje, $resumen, $inconsistentes, $indices, $comparacion
$h = function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Optimización - SMARTCARE CNS</title>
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

        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $h($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php $volverTema = 'oscuro'; include __DIR__ . '/../components/volver.php'; ?>

        <h2 class="fw-bold text-white mb-1">Optimización con triggers</h2>
        <p class="texto-suave mb-4">
            La tabla <code>resumen_medico</code> guarda los totales de citas por médico y se mantiene sola:
            los triggers <code>trg_cita_opt_*</code> la actualizan en cada alta, cambio de estado o baja de una cita.
            Así se lee <strong>una fila por médico</strong> en lugar de recorrer y agrupar toda la tabla <code>cita</code>.
        </p>

        <!-- Resumen + consistencia -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-diagram-3 me-2"></i>Resumen de citas por médico (leído de <code>resumen_medico</code>)</span>
                <form method="POST" action="index.php?controller=admin&action=optimizacion" class="m-0">
                    <input type="hidden" name="accion" value="reconstruir">
                    <button type="submit" class="btn btn-sm btn-primary"
                            onclick="return confirm('¿Recalcular todo el resumen desde la tabla cita?');">
                        <i class="bi bi-arrow-repeat"></i> Recalcular <code class="text-white">sp_reconstruir_resumen_medico</code>
                    </button>
                </form>
            </div>
            <div class="card-body">
                <?php if ($inconsistentes === 0): ?>
                    <div class="alert alert-success py-2">
                        <i class="bi bi-check-circle me-1"></i>
                        Verificación: el resumen coincide con el conteo real de la tabla <code>cita</code> en todos los médicos.
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning py-2">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <?= (int)$inconsistentes ?> médico(s) no coinciden con el conteo real. Usa <strong>Recalcular</strong> para repararlo.
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table tabla-bd align-middle">
                        <thead>
                            <tr><th>Médico</th><th>Especialidad</th><th>Total</th><th>Pendientes</th><th>Confirmadas</th><th>Completadas</th><th>Canceladas</th><th>Actualizado</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($resumen as $r): ?>
                            <tr>
                                <td><?= $h($r['medico']) ?></td>
                                <td><?= $h($r['especialidad']) ?></td>
                                <td><strong><?= (int)$r['total_citas'] ?></strong></td>
                                <td><?= (int)$r['pendientes'] ?></td>
                                <td><?= (int)$r['confirmadas'] ?></td>
                                <td><?= (int)$r['completadas'] ?></td>
                                <td><?= (int)$r['canceladas'] ?></td>
                                <td><?= $h(date('d/m/Y H:i', strtotime($r['ultima_actualizacion']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Comparación de rendimiento -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-speedometer2 me-2"></i>Comparación de rendimiento</span>
                <a href="index.php?controller=admin&action=optimizacion&benchmark=1" class="btn btn-sm btn-primary">
                    <i class="bi bi-play-fill"></i> Ejecutar prueba (300 repeticiones)
                </a>
            </div>
            <div class="card-body">
                <?php if ($comparacion): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="stat-tile">
                            <div class="valor"><?= $h(number_format($comparacion['directa']['medio_ms'], 3)) ?> ms</div>
                            <div class="etiqueta">Sin resumen: COUNT + GROUP BY sobre <code>cita</code> (promedio)</div></div></div>
                        <div class="col-md-4"><div class="stat-tile">
                            <div class="valor"><?= $h(number_format($comparacion['resumen']['medio_ms'], 3)) ?> ms</div>
                            <div class="etiqueta">Con resumen: lectura de <code>resumen_medico</code> (promedio)</div></div></div>
                        <div class="col-md-4"><div class="stat-tile">
                            <div class="valor"><?= $h(number_format($comparacion['veces_mas_rapido'], 1)) ?>×</div>
                            <div class="etiqueta">Veces más rápido (<?= (int)$comparacion['iteraciones'] ?> repeticiones)</div></div></div>
                    </div>
                    <p class="texto-suave small">
                        Con pocos datos la diferencia es pequeña; crece a medida que aumenta el número de citas,
                        porque la consulta directa recorre toda la tabla y el resumen siempre lee una fila por médico.
                    </p>
                    <div class="row g-3">
                        <?php foreach (['directa' => 'EXPLAIN sin resumen', 'resumen' => 'EXPLAIN con resumen'] as $clave => $titulo): ?>
                            <div class="col-lg-6">
                                <h6 class="text-white"><?= $h($titulo) ?></h6>
                                <div class="table-responsive">
                                    <table class="table tabla-bd table-sm">
                                        <thead><tr><th>Tabla</th><th>Tipo</th><th>Índice</th><th>Filas</th><th>Extra</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($comparacion[$clave]['explain'] as $ex): ?>
                                            <tr>
                                                <td><?= $h($ex['table']) ?></td>
                                                <td><?= $h($ex['type']) ?></td>
                                                <td><?= $h($ex['key'] ?? '—') ?></td>
                                                <td><?= $h($ex['rows']) ?></td>
                                                <td><?= $h($ex['Extra'] ?? '') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="texto-suave mb-0">
                        Pulsa el botón para medir cuánto tarda cada forma de obtener los totales y ver el plan de ejecución (<code>EXPLAIN</code>) de ambas.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Índices -->
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ol me-2"></i>Índices de apoyo (<code>idx_*</code>)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table tabla-bd align-middle">
                        <thead><tr><th>Tabla</th><th>Índice</th><th>Columnas</th></tr></thead>
                        <tbody>
                        <?php foreach ($indices as $i): ?>
                            <tr>
                                <td><?= $h($i['tabla']) ?></td>
                                <td><code><?= $h($i['indice']) ?></code></td>
                                <td><?= $h($i['columnas']) ?></td>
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
