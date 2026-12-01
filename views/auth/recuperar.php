<?php
// Variables que llegan desde AuthController::renderRecuperar()
$paso       = $paso       ?? 1;
$error      = $error      ?? '';
$info       = $info       ?? '';
$errores    = $errores    ?? [];
$old        = $old        ?? [];
$csrf       = $csrf       ?? '';
$correoMask = $correoMask ?? '';
$espera     = $espera     ?? 0;
$minutos    = $minutos    ?? 10;

$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

$textos = [
    1 => ['Recupera tu acceso', '¿Olvidaste tu contraseña?', 'Escribe el correo de tu cuenta y te enviaremos un código de 6 dígitos.'],
    2 => ['Revisa tu correo', 'Ingresa el código', 'Si el correo está registrado, recibirás un código de 6 dígitos que vence en ' . $minutos . ' minutos.'],
    3 => ['Último paso', 'Crea tu nueva contraseña', 'Elige una contraseña de 8 a 72 caracteres con al menos una letra y un número.'],
];
[$eyebrow, $titulo, $sub] = $textos[$paso];

$campo = function (string $name, string $label, string $icon, array $o = []) use ($errores, $old, $e) {
    $type  = $o['type'] ?? 'text';
    $id    = 'rec-' . $name;
    $msg   = $errores[$name] ?? '';
    $value = $type === 'password' ? '' : ($old[$name] ?? '');
    echo '<div class="field' . ($msg ? ' is-invalid' : '') . '">';
    echo '<label for="' . $id . '">' . $label . ' <span class="req">*</span></label><div class="input"><i class="bi ' . $icon . ' ico"></i>';
    echo '<input id="' . $id . '" name="' . $name . '" type="' . $type . '" value="' . $e($value) . '" ' . ($o['attrs'] ?? '') . '>';
    if ($type === 'password') {
        echo '<button type="button" class="eye" data-eye="' . $id . '" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye"></i></button>';
    }
    echo '</div>';
    if (!empty($o['meter'])) echo '<div class="meter" data-s="0"><span></span><span></span><span></span><span></span></div><div class="meter-txt"></div>';
    if (!empty($o['hint'])) echo '<div class="hint">' . $e($o['hint']) . '</div>';
    echo '<div class="msg">' . $e($msg) . '</div></div>';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartCare CNS - Recuperar cuenta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="auth-body">
<div class="auth-card" id="card">

    <section class="auth-panel auth-panel--login">
      <div class="auth-inner">
        <div class="brand"><img src="../assets/img/logo_cns.png" alt="Logo CNS"><span><b>SmartCare CNS</b><small>Caja Nacional de Salud</small></span></div>

        <ol class="steps" aria-label="Progreso">
            <li class="<?= $paso > 1 ? 'done' : 'active' ?>">Correo</li>
            <li class="<?= $paso > 2 ? 'done' : ($paso === 2 ? 'active' : '') ?>">Código</li>
            <li class="<?= $paso === 3 ? 'active' : '' ?>">Nueva contraseña</li>
        </ol>

        <p class="eyebrow"><?= $e($eyebrow) ?></p>
        <h1><?= $e($titulo) ?></h1>
        <p class="sub"><?= $e($sub) ?><?php if ($paso === 2 && $correoMask !== ''): ?> Revisa <b><?= $e($correoMask) ?></b> (y la carpeta de spam).<?php endif; ?></p>

        <?php if ($info): ?>
            <div class="alert ok"><i class="bi bi-check-circle-fill"></i><span><?= $e($info) ?></span></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert err"><i class="bi bi-exclamation-triangle-fill"></i><span><?= $e($error) ?></span></div>
        <?php endif; ?>

        <?php if ($paso === 1): ?>
        <form method="POST" action="index.php?controller=auth&action=recuperar" data-form="correo" novalidate>
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <?php $campo('correo', 'Correo electrónico', 'bi-envelope', ['type' => 'email', 'attrs' => 'placeholder="tucorreo@ejemplo.com" autocomplete="email" maxlength="120" autofocus']); ?>
            <button type="submit" class="btn-main">Enviar código</button>
            <p class="alt"><a href="index.php?controller=auth&action=login">Volver a iniciar sesión</a></p>
        </form>

        <?php elseif ($paso === 2): ?>
        <form method="POST" action="index.php?controller=auth&action=codigo" data-form="codigo" novalidate>
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <?php $campo('codigo', 'Código de 6 dígitos', 'bi-shield-lock', ['attrs' => 'class="code-input" placeholder="••••••" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus']); ?>
            <button type="submit" class="btn-main">Verificar código</button>
        </form>
        <div class="alt">
            ¿No te llegó?
            <form method="POST" action="index.php?controller=auth&action=codigo" id="form-reenviar" data-espera="<?= (int)$espera ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="accion" value="reenviar">
                <button type="submit" class="link-btn" id="btn-reenviar"<?= $espera > 0 ? ' disabled' : '' ?>>Reenviar código<?= $espera > 0 ? ' (' . (int)$espera . ' s)' : '' ?></button>
            </form>
        </div>
        <p class="alt"><a href="index.php?controller=auth&action=recuperar">Usar otro correo</a> · <a href="index.php?controller=auth&action=login">Volver a iniciar sesión</a></p>

        <?php else: ?>
        <form method="POST" action="index.php?controller=auth&action=nuevaClave" data-form="clave" novalidate>
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <?php
            $campo('clave', 'Nueva contraseña', 'bi-lock', ['type' => 'password', 'meter' => true, 'attrs' => 'placeholder="Mínimo 8 caracteres" maxlength="72" autocomplete="new-password" autofocus']);
            $campo('clave2', 'Confirmar contraseña', 'bi-shield-lock', ['type' => 'password', 'attrs' => 'placeholder="Repite tu contraseña" maxlength="72" autocomplete="new-password"']);
            ?>
            <button type="submit" class="btn-main">Cambiar contraseña</button>
            <p class="alt"><a href="index.php?controller=auth&action=login">Cancelar</a></p>
        </form>
        <?php endif; ?>
      </div>
    </section>

    <aside class="auth-overlay" aria-hidden="true">
        <div class="ov ov--login">
            <div class="glass"><img src="../assets/img/logo_cns.png" alt="CNS"><span class="chip c1"><i class="bi bi-envelope-check"></i></span><span class="chip c2"><i class="bi bi-shield-lock"></i></span></div>
            <p class="eyebrow">Tu cuenta, protegida</p>
            <h2>Recupera tu acceso</h2>
            <p>Verificamos tu identidad con un código enviado a tu correo y luego creas una contraseña nueva.</p>
            <a class="btn-ghost" href="index.php?controller=auth&action=login"><i class="bi bi-arrow-left"></i> Iniciar sesión</a>
            <small>El código vence en <?= (int)$minutos ?> minutos</small>
        </div>
    </aside>
</div>

<script>
(function () {
  'use strict';
  const mailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  const rules = {
    correo: {
      correo: v => !v ? 'Ingresa tu correo.' : v.length > 120 || !mailRe.test(v) ? 'Correo electrónico inválido.' : ''
    },
    codigo: {
      codigo: v => /^\d{6}$/.test(v) ? '' : 'Ingresa los 6 dígitos del código.'
    },
    clave: {
      clave: v => v.length < 8 ? 'Mínimo 8 caracteres.' : v.length > 72 ? 'Máximo 72 caracteres.' : !/[A-Za-z]/.test(v) || !/\d/.test(v) ? 'Incluye al menos una letra y un número.' : '',
      clave2: (v, f) => !v ? 'Confirma tu contraseña.' : v !== f.elements.clave.value ? 'Las contraseñas no coinciden.' : ''
    }
  };

  function setState(input, msg) {
    const wrap = input.closest('.field'); if (!wrap) return;
    wrap.classList.toggle('is-invalid', !!msg);
    const box = wrap.querySelector('.msg'); if (box) box.textContent = msg;
  }
  function validate(input) {
    const form = input.form, set = rules[form.dataset.form], fn = set && set[input.name];
    if (!fn) return true;
    const v = input.type === 'password' ? input.value : input.value.trim();
    const msg = fn(v, form); setState(input, msg); return !msg;
  }

  function meter(input) {
    const wrap = input.closest('.field'), bar = wrap.querySelector('.meter'); if (!bar) return;
    const v = input.value; let s = 0;
    if (v.length >= 8) s++; if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
    if (!v) s = 0;
    bar.dataset.s = s;
    wrap.querySelector('.meter-txt').textContent = v ? ['', 'Débil', 'Regular', 'Buena', 'Fuerte'][s] : '';
  }

  document.querySelectorAll('form[data-form]').forEach(form => {
    form.querySelectorAll('input:not([type=hidden])').forEach(input => {
      input.addEventListener('input', () => {
        if (input.name === 'codigo') input.value = input.value.replace(/\D/g, '').slice(0, 6);
        if (input.dataset.touched || input.closest('.field').classList.contains('is-invalid')) validate(input);
        if (input.name === 'clave') { meter(input); const c2 = form.elements.clave2; if (c2 && c2.dataset.touched) validate(c2); }
      });
      input.addEventListener('blur', () => { if (input.value !== '' || input.dataset.touched) { input.dataset.touched = '1'; validate(input); } });
    });

    form.addEventListener('submit', ev => {
      let first = null;
      form.querySelectorAll('input:not([type=hidden])').forEach(i => { i.dataset.touched = '1'; if (!validate(i) && !first) first = i; });
      if (first) {
        ev.preventDefault(); first.focus();
        form.classList.remove('shake'); void form.offsetWidth; form.classList.add('shake');
        return;
      }
      const btn = form.querySelector('.btn-main');
      btn.dataset.txt = btn.textContent; btn.disabled = true; btn.textContent = 'Procesando…';
    });
  });
  window.addEventListener('pageshow', () => document.querySelectorAll('.btn-main').forEach(b => {
    b.disabled = false; if (b.dataset.txt) b.textContent = b.dataset.txt;
  }));

  document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
    const i = document.getElementById(b.dataset.eye), show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.firstElementChild.className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
  }));

  // Cuenta regresiva del botón "Reenviar código"
  const reenviar = document.getElementById('form-reenviar');
  if (reenviar) {
    const btn = document.getElementById('btn-reenviar');
    let seg = parseInt(reenviar.dataset.espera, 10) || 0;
    if (seg > 0) {
      const t = setInterval(() => {
        seg--;
        if (seg <= 0) { clearInterval(t); btn.disabled = false; btn.textContent = 'Reenviar código'; }
        else btn.textContent = 'Reenviar código (' + seg + ' s)';
      }, 1000);
    }
    reenviar.addEventListener('submit', () => { btn.disabled = true; });
  }
})();
</script>
</body>
</html>
