<?php
// Errores por campo y valores escritos (los envía el controlador si algo falló)
$errores = $errores ?? [];
$old     = $old     ?? [];
$h       = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$val     = function (string $campo) use ($old, $editarUsuario) {
    if (array_key_exists($campo, $old)) return $old[$campo];
    return $editarUsuario ? ($editarUsuario[$campo] ?? '') : '';
};
$rolSel = $old['rol'] ?? ($editarUsuario['rol'] ?? 'paciente');
$espSel = (string)($old['especialidad'] ?? ($editarMedico['especialidad_id'] ?? ''));
// Un campo del formulario: input + mensaje de error debajo (mismo patrón que el login)
$campo = function (string $col, string $name, string $type, string $placeholder, string $attrs = '') use ($errores, $val, $h) {
    $msg   = $errores[$name] ?? '';
    $value = $type === 'password' ? '' : $val($name);
    echo '<div class="' . $col . ' vf' . ($msg ? ' is-invalid' : '') . '">';
    echo '<input type="' . $type . '" name="' . $name . '" class="form-control" value="' . $h($value) . '" placeholder="' . $h($placeholder) . '" ' . $attrs . '>';
    echo '<div class="vf-msg">' . $h($msg) . '</div></div>';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - SMARTCARE CNS</title>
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
            <div class="alert alert-<?= strpos($mensaje, 'Error') === 0 ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php $volverTema = 'oscuro'; include __DIR__ . '/../components/volver.php'; ?>

        <h2 class="fw-bold text-white mb-4">Gestión de Usuarios</h2>

        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-person-plus me-2"></i>
                <?= $editarUsuario ? 'Actualizar Usuario' : 'Crear Nuevo Usuario' ?>
            </div>
            <div class="card-body">
                <form method="POST"
                      action="index.php?controller=admin&action=index<?= $editarUsuario ? '&editar=' . $editarUsuario['id'] : '' ?>"
                      class="row g-3" data-form="usuario" data-edicion="<?= $editarUsuario ? '1' : '0' ?>" novalidate autocomplete="off">
                    <?php if ($editarUsuario): ?>
                        <input type="hidden" name="id" value="<?= $editarUsuario['id'] ?>">
                    <?php endif; ?>

                    <?php
                    $campo('col-md-2', 'nombre',     'text', 'Nombre',                      'maxlength="40"');
                    $campo('col-md-2', 'ap_paterno', 'text', 'Apellido paterno',            'maxlength="40"');
                    $campo('col-md-2', 'ap_materno', 'text', 'Apellido materno (opcional)', 'maxlength="40"');
                    $campo('col-md-2', 'ci',         'text', 'CI',                          'maxlength="13"');
                    $campo('col-md-4', 'matricula',  'text', 'Matrícula / Nº asegurado',    'maxlength="20"');
                    ?>

                    <div class="col-md-6 vf<?= isset($errores['especialidad']) ? ' is-invalid' : '' ?>" id="campo-especialidad" style="display: none;">
                        <select name="especialidad" class="form-control">
                            <option value="">Seleccione especialidad</option>
                            <?php foreach ($especialidades as $esp): ?>
                                <option value="<?= $esp['id'] ?>" <?= $espSel === (string)$esp['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($esp['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="vf-msg"><?= $h($errores['especialidad'] ?? '') ?></div>
                    </div>

                    <?php
                    $campo('col-md-4', 'correo', 'email', 'Correo electrónico', 'id="correo" maxlength="120"');
                    $campo('col-md-3', 'clave', 'password', $editarUsuario ? 'Nueva contraseña (opcional)' : 'Contraseña',
                           'maxlength="72" autocomplete="new-password"');
                    ?>
                    <div class="col-md-3">
                        <select name="rol" id="rol" class="form-select">
                            <option value="paciente"      <?= $rolSel === 'paciente'      ? 'selected' : '' ?>>Paciente</option>
                            <option value="medico"        <?= $rolSel === 'medico'        ? 'selected' : '' ?>>Médico</option>
                            <option value="recepcionista" <?= $rolSel === 'recepcionista' ? 'selected' : '' ?>>Recepcionista</option>
                            <option value="admin"         <?= $rolSel === 'admin'         ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-<?= $editarUsuario ? 'save' : 'plus-circle' ?>"></i>
                            <?= $editarUsuario ? 'Actualizar Usuario' : 'Crear Usuario' ?>
                        </button>
                        <?php if ($editarUsuario): ?>
                            <a href="index.php?controller=admin&action=index" class="btn btn-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-2">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white">Lista de Usuarios</h5>
                    <input type="text" id="buscador" class="form-control search-input"
                           placeholder="Buscar por nombre, correo o CI...">
                </div>
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item"><button class="nav-link active"  data-bs-toggle="tab" data-bs-target="#todos">Todos</button></li>
                    <li class="nav-item"><button class="nav-link"         data-bs-toggle="tab" data-bs-target="#pacientes">Pacientes</button></li>
                    <li class="nav-item"><button class="nav-link"         data-bs-toggle="tab" data-bs-target="#medicos">Médicos</button></li>
                    <li class="nav-item"><button class="nav-link"         data-bs-toggle="tab" data-bs-target="#recepcionistas">Recepcionistas</button></li>
                    <li class="nav-item"><button class="nav-link"         data-bs-toggle="tab" data-bs-target="#admins">Administradores</button></li>
                </ul>
                <div class="tab-content">
                    <?= tabUsuarios($usuarios, null,             'todos',           true) ?>
                    <?= tabUsuarios($usuarios, 'paciente',       'pacientes') ?>
                    <?= tabUsuarios($usuarios, 'medico',         'medicos') ?>
                    <?= tabUsuarios($usuarios, 'recepcionista',  'recepcionistas') ?>
                    <?= tabUsuarios($usuarios, 'admin',          'admins') ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php
function tabUsuarios(array $usuarios, ?string $rol, string $id, bool $activo = false): string {
    $active = $activo ? 'show active' : '';
    ob_start(); ?>
    <div class="tab-pane fade <?= $active ?>" id="<?= $id ?>">
        <div class="table-responsive">
            <table class="table table-striped tabla align-middle">
                <thead>
                    <tr>
                        <th>Nombre Completo</th>
                        <th>CI</th>
                        <th>Matrícula</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <?php if ($rol === 'medico' || $rol === null): ?><th>Especialidad</th><?php endif; ?>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $u):
                    if ($rol && $u['rol'] !== $rol) continue; ?>
                    <tr>
                        <td><?= htmlspecialchars(trim($u['nombre'] . ' ' . ($u['ap_paterno'] ?? $u['apellido'] ?? '') . ' ' . ($u['ap_materno'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars($u['ci'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($u['matricula'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($u['correo']) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($u['rol'])) ?></span></td>
                        <?php if ($u['rol'] === 'medico' || $rol === null): ?>
                            <td><?= htmlspecialchars($u['especialidad_nombre'] ?? '—') ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($u['estado'] == 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?controller=admin&action=index&editar=<?= $u['id'] ?>"
                               class="btn btn-sm btn-primary me-1">Editar</a>
                            <?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
                            <form method="post" action="index.php?controller=admin&action=index" class="d-inline"
                                  onsubmit="return confirm('¿Cambiar el estado (activo/inactivo) de esta cuenta?');">
                                <input type="hidden" name="toggle" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-warning">Estado</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php return ob_get_clean();
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('buscador').addEventListener('keyup', function () {
    const valor = this.value.toLowerCase();
    document.querySelectorAll('.tabla tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(valor) ? '' : 'none';
    });
});

const rolSelect     = document.getElementById('rol');
const espDiv        = document.getElementById('campo-especialidad');
const correoInput   = document.getElementById('correo');
const nombreInput   = document.querySelector('input[name="nombre"]');
const apellidoInput = document.querySelector('input[name="ap_paterno"]');
let correoManual    = false;

function toggleMedicoFields() {
    const esMedico = rolSelect.value === 'medico';
    espDiv.style.display = esMedico ? 'block' : 'none';
    espDiv.querySelector('select').required = esMedico;
}

function generarCorreo() {
    if (correoManual) return;
    const dominios = { admin: '@cns.com', medico: '@cns.org.bo', recepcionista: '@cns.rec.bo' };
    const dominio  = dominios[rolSelect.value] ?? '';
    // Sin tildes ni espacios (María José → mariajose) para que el correo generado siempre sea válido
    const limpio   = t => t.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '');
    const nombre   = limpio(nombreInput.value);
    const apellido = limpio(apellidoInput.value);
    if (nombre && apellido && dominio) {
        correoInput.value    = `${nombre}.${apellido}${dominio}`;
        correoInput.readOnly = true;
        if (correoInput.dataset.touched || correoInput.closest('.vf').classList.contains('is-invalid')) validar(correoInput);
    } else {
        correoInput.readOnly = false;
    }
}

rolSelect.addEventListener('change',  () => { toggleMedicoFields(); generarCorreo(); });
nombreInput.addEventListener('input',  generarCorreo);
apellidoInput.addEventListener('input', generarCorreo);
correoInput.addEventListener('input',  () => { correoManual = true; });

const formUsuario = document.querySelector('form[data-form="usuario"]');
const esEdicion   = formUsuario.dataset.edicion === '1';
const nameRe = /^\p{L}+(?: \p{L}+)*$/u;
const mailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const esMedico = () => rolSelect.value === 'medico';
const persona = (que, obligatorio) => v => !v ? (obligatorio ? 'Ingresa ' + que + '.' : '')
    : v.length < 2 || v.length > 40 ? 'Entre 2 y 40 caracteres.'
    : !nameRe.test(v) ? 'Solo letras y espacios.' : '';
const reglas = {
    nombre:       persona('el nombre', true),
    ap_paterno:   persona('el apellido paterno', true),
    ap_materno:   persona('el apellido materno', false),
    ci:           v => !v ? 'Ingresa el CI.' : !/^\d{5,9}(-[0-9A-Z]{1,2})?$/.test(v) ? 'CI inválido (ej: 1234567 o 1234567-1A).' : '',
    matricula:    v => !v ? (esMedico() ? 'Ingresa el número de matrícula.' : '')
                       : !/^[A-Za-z0-9\-]{3,20}$/.test(v) ? '3 a 20 letras, números o guiones.' : '',
    especialidad: v => esMedico() && !v ? 'Selecciona una especialidad.' : '',
    correo:       v => !v ? 'Ingresa el correo.' : v.length > 120 || !mailRe.test(v) ? 'Correo electrónico inválido.' : '',
    clave:        v => !v ? (esEdicion ? '' : 'Ingresa una contraseña.')
                       : v.length < 8 ? 'Mínimo 8 caracteres.' : v.length > 72 ? 'Máximo 72 caracteres.'
                       : !/[A-Za-z]/.test(v) || !/\d/.test(v) ? 'Incluye al menos una letra y un número.' : ''
};
const camposVf = Object.keys(reglas).map(n => formUsuario.elements[n]);

function validar(input) {
    const wrap = input.closest('.vf'), v = input.type === 'password' ? input.value : input.value.trim();
    const msg = reglas[input.name](v);
    wrap.classList.toggle('is-invalid', !!msg);
    wrap.classList.toggle('is-valid', !msg && v !== '');
    wrap.querySelector('.vf-msg').textContent = msg;
    return !msg;
}

camposVf.forEach(input => {
    input.addEventListener('input', () => {
        if (input.name === 'ci') input.value = input.value.toUpperCase().replace(/[^0-9A-Z\-]/g, '');
        if (input.dataset.touched || input.closest('.vf').classList.contains('is-invalid')) validar(input);
    });
    input.addEventListener('blur', () => {
        if (['nombre', 'ap_paterno', 'ap_materno'].includes(input.name)) input.value = input.value.trim().replace(/\s+/g, ' ');
        if (input.value !== '' || input.dataset.touched) { input.dataset.touched = '1'; validar(input); }
    });
    if (input.tagName === 'SELECT') input.addEventListener('change', () => { input.dataset.touched = '1'; validar(input); });
});

// Al cambiar el rol cambian los requisitos (matrícula y especialidad): se revalidan si ya se tocaron
rolSelect.addEventListener('change', () => {
    ['matricula', 'especialidad'].forEach(n => {
        const i = formUsuario.elements[n];
        if (i.dataset.touched || i.closest('.vf').classList.contains('is-invalid')) validar(i);
    });
});

const btnGuardar = formUsuario.querySelector('button[type="submit"]');
formUsuario.addEventListener('submit', ev => {
    let primero = null;
    camposVf.forEach(i => { i.dataset.touched = '1'; if (!validar(i) && !primero) primero = i; });
    if (primero) {
        ev.preventDefault();
        primero.focus();
        formUsuario.classList.remove('vf-shake'); void formUsuario.offsetWidth; formUsuario.classList.add('vf-shake');
        return;
    }
    btnGuardar.disabled = true;   // evita enviar dos veces
});
window.addEventListener('pageshow', () => { btnGuardar.disabled = false; });

window.addEventListener('load', () => {
    // Si el servidor rechazó el correo (por ejemplo, ya existe), se deja editarlo en vez de regenerarlo
    if (correoInput.closest('.vf').classList.contains('is-invalid')) { correoManual = true; correoInput.readOnly = false; }
    toggleMedicoFields(); generarCorreo();
    const primero = formUsuario.querySelector('.vf.is-invalid input, .vf.is-invalid select');
    if (primero) primero.focus();
});
</script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
