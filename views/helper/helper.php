<?php
$horarios = ['08:00:00','08:30:00','09:00:00','09:30:00','10:00:00','10:30:00','11:00:00','11:30:00',
             '14:00:00','14:30:00','15:00:00','15:30:00','16:00:00','16:30:00','17:00:00'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recepción - Helper</title>
    <link rel="stylesheet" href="../assets/css/styles_helper.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body class="rol-recepcion">

<div class="header">
    <a class="sb-brand" href="index.php?controller=helper&action=index" style="background:none!important"><img src="../assets/img/logo_cns.png" alt="Logo CNS"><span><b>SMARTCARE CNS</b><small>Recepción</small></span></a>
    <div>Bienvenido, <strong><?= htmlspecialchars($userData['nombre'] ?? 'Helper') ?></strong></div>
    <a href="index.php?controller=auth&action=logout" style="color:var(--danger); text-decoration:none; font-weight:500;">Cerrar Sesión</a>
</div>

<div class="container" style="max-width:1100px; margin:0 auto; padding:0 20px;">
<div style="margin-top:20px;"><?php include __DIR__ . '/../components/volver.php'; ?></div>
    <?php if (!empty($mensaje)): ?>
        <div class="alert <?= strpos($mensaje, 'correctamente') !== false ? 'alert-success' : (strpos($mensaje, 'ocupado') !== false ? 'alert-warning' : 'alert-danger') ?>">
            <?= $mensaje ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'actualizado'): ?>
        <div class="alert alert-success">Cita actualizada correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'ocupado'): ?>
        <div class="alert alert-warning">El médico ya tiene una cita en ese horario.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'ausente'): ?>
        <div class="alert alert-warning">El médico está ausente en esa fecha (ausencia aprobada). Elige otra fecha u otro médico.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'no_guardado'): ?>
        <div class="alert alert-danger">No se pudo guardar el cambio de la cita. Intenta nuevamente.</div>
    <?php endif; ?>

    <?php
        $erroresAgenda = [
            'cerrada'         => 'La cita ya fue atendida o cancelada: no se puede modificar.',
            'medico_inactivo' => 'El médico seleccionado está inactivo o no habilitado para nuevas citas.',
            'fuera_horario'   => 'El médico no atiende en ese día u horario. Elige otro.',
            'transicion'      => 'Ese cambio de estado no está permitido. «Completada» solo la registra el médico al guardar el diagnóstico; una cita cancelada o atendida no se reabre.',
            'cita_inexistente'=> 'La cita indicada no existe.',
        ];
        $claveErr = $_GET['error'] ?? '';
        if (is_string($claveErr) && isset($erroresAgenda[$claveErr])): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($erroresAgenda[$claveErr]) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'motivo_invalido'): ?>
        <div class="alert alert-danger">El motivo debe tener entre 3 y 255 caracteres, con texto real y sin símbolos raros.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'fecha_invalida'): ?>
        <div class="alert alert-danger">Fecha u hora inválida: debe ser un día hábil, no pasado y dentro de los próximos <?= CitaModel::DIAS_MAX_ANTICIPACION ?> días.</div>
    <?php endif; ?>

   <div class="tabs" style="margin-bottom:35px;">
    <a href="index.php?controller=helper&action=index&tab=agenda"
       class="tab <?= ($tab === 'agenda' || $tab === '') ? 'active' : '' ?>">
       Agenda
    </a>

    <a href="index.php?controller=helper&action=escanear"
       class="tab">Escanear
    </a>

    <a href="index.php?controller=helper&action=index&tab=agendar"
       class="tab <?= $tab === 'agendar' ? 'active' : '' ?>">
       Nueva Cita
    </a>

    <a href="index.php?controller=helper&action=index&tab=fichas"
       class="tab <?= $tab === 'fichas' ? 'active' : '' ?>">
       Fichas
    </a>

    <a href="index.php?controller=helper&action=index&tab=reportes"
       class="tab <?= $tab === 'reportes' ? 'active' : '' ?>">
       Reportes
    </a>

</div>

    <?php if ($tab === 'agendar'): ?>
    <?php
        /*
         * $horariosMedicos lo debe enviar el controlador:
         *   [ medico_id => [ ['dia_semana' => 1, 'hora_inicio' => '08:00:00', 'hora_fin' => '12:00:00'], ... ], ... ]
         * dia_semana acepta 1=Lunes ... 7=Domingo (o 0=Domingo), o el nombre del día en español.
         * Si el controlador todavía no lo envía, el formulario usa la lista fija $horarios.
         */
        $hmJson = isset($horariosMedicos)
            ? json_encode((object)$horariosMedicos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
            : 'null';
        $defJson = json_encode(array_map(function ($h) { return substr($h, 0, 5); }, $horarios), JSON_HEX_TAG);
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
        $ocupJson  = json_encode((object)($ocupadosMedicos ?? []),  $jsonFlags);   // medico_id => ['Y-m-d H:i', ...]
        $ausJson   = json_encode((object)($ausenciasMedicos ?? []), $jsonFlags);   // medico_id => ['Y-m-d', ...]
    ?>
    <style>
        .cita-paso{grid-column:1 / -1}
        .cita-paso[hidden]{display:none!important}
        #paso-cita{display:grid;gap:20px}
        .tipo-opciones{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .tipo-card{position:relative;display:block;background:#f8fafc;border:1.5px solid var(--line,#e2e8f0);border-radius:16px;padding:20px;cursor:pointer;transition:border-color .15s,background .15s}
        .tipo-card:hover{border-color:var(--a3,#2563eb)}
        .tipo-card:focus-within{outline:3px solid var(--tint-b,#bfdbfe);outline-offset:2px}
        .tipo-card.activo{border-color:var(--a3,#2563eb);background:var(--tint,#eff6ff)}
        .tipo-card strong{display:block;font-size:17px;color:var(--navy,#102848);margin-bottom:4px}
        .tipo-card span{font-size:13px;color:var(--mut,#64748b)}
        .tipo-radio{position:absolute!important;opacity:0!important;width:1px!important;height:1px!important;margin:0!important;padding:0!important;pointer-events:none}
        .cita-panel{background:#f8fafc;border:1.5px solid var(--line,#e2e8f0);border-radius:16px;padding:18px}
        .cita-panel h3{margin:0 0 4px;font-size:16px;color:var(--navy,#102848)}
        .cita-panel .sub{margin:0 0 12px;font-size:13px;color:var(--mut,#64748b)}
        .cita-panel .campos{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .cita-panel .campos .ancho{grid-column:1 / -1}
        .cita-panel .lbl{display:block;margin-bottom:4px;font-size:13px;color:var(--mut,#64748b)}
        .busq-fila{display:flex;gap:8px}
        .busq-fila input{flex:1;min-width:0}
        .busq-fila button{flex:none;font-size:14px;padding:0 22px;border:0;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
        #horario-lista{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
        .hz-dia{background:#fff;border:1.5px solid var(--line,#e2e8f0);border-radius:12px;padding:10px 12px}
        .hz-dia b{display:block;color:var(--navy,#102848);margin-bottom:2px}
        .hz-dia span{font-size:13px;color:var(--mut,#64748b)}
        .hz-dia.sel{border-color:var(--a3,#2563eb);background:var(--tint,#eff6ff)}
        .hz-vacio{margin:0;color:#b91c1c;font-weight:600}
        #aviso-fecha{min-height:1.2em}
        #aviso-fecha.err{color:#b91c1c;font-weight:600}
        @media (max-width:820px){.tipo-opciones{grid-template-columns:1fr}.cita-panel .campos{grid-template-columns:1fr}}
    </style>
    <div class="card">
        <h2>Agendar Nueva Cita</h2>
        <form method="POST" action="index.php?controller=helper&action=index&tab=agendar" class="form-grid" id="form-cita">

            <!-- PASO 1: tipo de paciente -->
            <div class="cita-paso" id="paso-tipo">
                <div class="tipo-opciones" role="radiogroup" aria-label="Tipo de paciente">
                    <label class="tipo-card">
                        <input type="radio" name="tipo_paciente" value="nuevo" class="tipo-radio">
                        <strong>Paciente nuevo</strong>
                        <span>Es su primera vez: regístralo con sus datos.</span>
                    </label>
                    <label class="tipo-card">
                        <input type="radio" name="tipo_paciente" value="antiguo" class="tipo-radio">
                        <strong>Paciente antiguo</strong>
                        <span>Ya está registrado: búscalo por CI o nombre.</span>
                    </label>
                </div>
            </div>

            <!-- PASO 2a: paciente antiguo (lista de la BD, se filtra con cada número/letra) -->
            <div class="cita-paso" id="paso-antiguo" hidden>
                <div class="cita-panel" data-buscador data-tipo="paciente" data-plural="pacientes" data-requerido="1">
                    <h3>Paciente antiguo</h3>
                    <p class="sub">Busca por carnet (CI), nombre o apellido y haz clic en el paciente.</p>
                    <input type="hidden" name="paciente" class="bq-hid" value="">
                    <div class="busq-fila bq-fila">
                        <input type="text" class="bq-input" autocomplete="off" inputmode="search" placeholder="Ej: 6743017 o Álvarez">
                        <button type="button" class="bq-btn btn-success">&#128269; Buscar</button>
                    </div>
                    <div class="bq-elegido" style="display:none;padding:10px 14px;border-radius:12px;background:var(--tint);color:var(--a3);
                         font-weight:600;align-items:center;justify-content:space-between;gap:10px;">
                        <span class="bq-elegido-txt"></span>
                        <button type="button" class="bq-quitar" style="border:0;background:transparent;color:var(--a3);font-weight:700;cursor:pointer;font-size:14px;">Cambiar &#10005;</button>
                    </div>
                    <div class="bq-panel">
                        <small class="bq-ayuda" style="display:block;margin:8px 0;color:var(--mut);"><?= count($pacientes ?? []) ?> pacientes registrados.</small>
                        <ul class="bq-lista" role="listbox" style="margin:0;padding:4px;list-style:none;max-height:250px;overflow-y:auto;background:#fff;border:1.5px solid var(--line);border-radius:12px;">
                            <?php foreach (($pacientes ?? []) as $p):
                                $pNom = trim(($p['nombre'] ?? '') . ' ' . ($p['apellido'] ?? ''));
                                $pCi  = trim((string)($p['ci'] ?? '')); ?>
                            <li role="option" class="bq-item" data-id="<?= (int)$p['id'] ?>"
                                data-nombre="<?= htmlspecialchars($pNom) ?>" data-clave="<?= htmlspecialchars($pCi) ?>"
                                data-extra="<?= $pCi !== '' ? 'CI: ' . htmlspecialchars($pCi) : 'sin CI' ?>"
                                style="padding:9px 12px;border-radius:8px;cursor:pointer;display:flex;gap:10px;justify-content:space-between;flex-wrap:wrap;">
                                <span class="bq-n" style="font-weight:600;"><?= htmlspecialchars($pNom) ?></span>
                                <span class="bq-c" style="color:var(--mut);"><?= $pCi !== '' ? 'CI: ' . htmlspecialchars($pCi) : 'sin CI' ?></span>
                            </li>
                            <?php endforeach; ?>
                            <li class="bq-vacio" style="display:<?= empty($pacientes) ? 'block' : 'none' ?>;padding:10px 12px;color:var(--mut);">
                                <?php if (empty($pacientes)): ?>
                                    No hay pacientes activos registrados en la base de datos.
                                <?php else: ?>
                                    No hay un paciente registrado con &ldquo;<span class="bq-vacio-txt"></span>&rdquo;.
                                    <a href="#" class="bq-usar-ci" style="font-weight:600;">Registrarlo como paciente nuevo</a>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                    <small class="bq-error" style="display:none;margin-top:8px;color:#b91c1c;font-weight:600;">Selecciona un paciente de la lista.</small>
                </div>
            </div>

            <!-- PASO 2b: paciente nuevo -->
            <div class="cita-paso" id="paso-nuevo" hidden>
                <div class="cita-panel">
                    <h3>Paciente nuevo</h3>
                    <p class="sub">Completa sus datos para registrarlo junto con la cita.</p>
                    <div class="campos">
                        <input type="text" name="nombre_nuevo"     placeholder="Nombre" maxlength="40" pattern="[A-Za-zÀ-ÿÑñ]+( [A-Za-zÀ-ÿÑñ]+)*" title="Solo letras y espacios">
                        <input type="text" name="ap_paterno_nuevo" placeholder="Apellido paterno" maxlength="40" pattern="[A-Za-zÀ-ÿÑñ]+( [A-Za-zÀ-ÿÑñ]+)*" title="Solo letras y espacios">
                        <input type="text" class="ancho" name="ap_materno_nuevo" placeholder="Apellido materno (opcional)" maxlength="40" pattern="[A-Za-zÀ-ÿÑñ]+( [A-Za-zÀ-ÿÑñ]+)*" title="Solo letras y espacios">
                        <input type="text" class="ancho" name="ci_nuevo" placeholder="Carnet de Identidad (CI)" maxlength="13" pattern="\d{5,9}(-[0-9A-Za-z]{1,2})?" title="5 a 9 dígitos, complemento opcional: 1234567-1A">
                    </div>
                </div>
            </div>

            <!-- PASO 3: médico, horario real, fecha y hora -->
            <div class="cita-paso" id="paso-cita" hidden>
                <!-- Médico: lista filtrable (por nombre, apellido o especialidad) -->
                <div class="cita-panel" data-buscador data-tipo="medico" data-plural="médicos" data-requerido="1">
                    <h3>Médico</h3>
                    <p class="sub">Busca por nombre, apellido o especialidad y haz clic en el médico.</p>
                    <input type="hidden" name="medico" class="bq-hid" value="">
                    <div class="busq-fila bq-fila">
                        <input type="text" class="bq-input" autocomplete="off" inputmode="search" placeholder="Ej: Cardiología o Vargas">
                        <button type="button" class="bq-btn btn-success">&#128269; Buscar</button>
                    </div>
                    <div class="bq-elegido" style="display:none;padding:10px 14px;border-radius:12px;background:var(--tint);color:var(--a3);
                         font-weight:600;align-items:center;justify-content:space-between;gap:10px;">
                        <span class="bq-elegido-txt"></span>
                        <button type="button" class="bq-quitar" style="border:0;background:transparent;color:var(--a3);font-weight:700;cursor:pointer;font-size:14px;">Cambiar &#10005;</button>
                    </div>
                    <div class="bq-panel">
                        <small class="bq-ayuda" style="display:block;margin:8px 0;color:var(--mut);"><?= count($medicos ?? []) ?> médicos disponibles.</small>
                        <ul class="bq-lista" role="listbox" style="margin:0;padding:4px;list-style:none;max-height:230px;overflow-y:auto;background:#fff;border:1.5px solid var(--line);border-radius:12px;">
                            <?php foreach (($medicos ?? []) as $med):
                                $mNom = trim(($med['nombre'] ?? '') . ' ' . ($med['apellido'] ?? ''));
                                $mEsp = trim((string)($med['especialidad'] ?? '')) ?: 'Sin especialidad'; ?>
                            <li role="option" class="bq-item" data-id="<?= (int)$med['medico_id'] ?>"
                                data-nombre="<?= htmlspecialchars($mNom) ?>" data-clave="<?= htmlspecialchars($mEsp) ?>"
                                data-extra="<?= htmlspecialchars($mEsp) ?>"
                                style="padding:9px 12px;border-radius:8px;cursor:pointer;display:flex;gap:10px;justify-content:space-between;flex-wrap:wrap;">
                                <span class="bq-n" style="font-weight:600;">Dr(a). <?= htmlspecialchars($mNom) ?></span>
                                <span class="bq-c" style="color:var(--mut);"><?= htmlspecialchars($mEsp) ?></span>
                            </li>
                            <?php endforeach; ?>
                            <li class="bq-vacio" style="display:<?= empty($medicos) ? 'block' : 'none' ?>;padding:10px 12px;color:var(--mut);">
                                <?php if (empty($medicos)): ?>
                                    No hay médicos activos registrados.
                                <?php else: ?>
                                    No hay un médico que coincida con &ldquo;<span class="bq-vacio-txt"></span>&rdquo;.
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                    <small class="bq-error" style="display:none;margin-top:8px;color:#b91c1c;font-weight:600;">Selecciona un médico de la lista.</small>
                </div>

                <!-- Horario real de atención del médico elegido -->
                <div class="cita-panel" id="panel-horario" hidden>
                    <h3>Horario de atención</h3>
                    <p class="sub">Días y horas en que atiende el médico elegido.</p>
                    <div id="horario-lista"></div>
                </div>

                <div class="cita-panel">
                    <h3>Fecha y hora</h3>
                    <p class="sub" id="aviso-fecha">Elige un médico para ver cuándo atiende.</p>
                    <div class="campos">
                        <div>
                            <label class="lbl" for="cita-fecha">Fecha</label>
                            <input type="date" id="cita-fecha" name="fecha" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . CitaModel::DIAS_MAX_ANTICIPACION . ' days')) ?>">
                        </div>
                        <div>
                            <label class="lbl" for="cita-hora">Hora</label>
                            <select id="cita-hora" name="hora">
                                <option value="">Elige primero un médico</option>
                            </select>
                        </div>
                        <textarea class="ancho" name="motivo" rows="3" maxlength="255" placeholder="Motivo de la consulta (opcional)"></textarea>
                    </div>
                </div>

                <button type="submit" name="agendar" class="btn-success">Agendar Cita</button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        const form = document.getElementById('form-cita');
        if (!form) return;

        // Datos del controlador. HM = null significa que aún no envía los horarios por médico.
        const HM = <?= $hmJson ?>;
        const DEFECTO = <?= $defJson ?>;
        const OCUP = <?= $ocupJson ?>;   // citas ya tomadas por médico
        const AUS  = <?= $ausJson ?>;    // fechas de ausencia aprobada por médico
        const PASO = 30; // minutos por cita

        const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        const ABREV = { lun: 1, mar: 2, mie: 3, jue: 4, vie: 5, sab: 6, dom: 7 };
        const $ = s => form.querySelector(s);
        const el = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt !== undefined) n.textContent = txt; return n; };
        const norm = t => (t || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const aMin = t => { const p = String(t).split(':'); return (+p[0]) * 60 + (+p[1] || 0); };
        const aHora = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
        const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const diaNum = d => /^\d+$/.test(String(d)) ? (+d === 0 ? 7 : +d) : (ABREV[norm(d).slice(0, 3)] || 0);
        const rango = l => l.map(x => aHora(x[0]) + ' – ' + aHora(x[1])).join(' · ');

        // Bloques de atención del médico: { 1: [[480,720],[840,1020]], 3: [...] }
        function bloques(id) {
            const out = {};
            ((HM && HM[id]) || []).forEach(r => {
                const n = diaNum(r.dia_semana), a = aMin(r.hora_inicio), b = aMin(r.hora_fin);
                if (n >= 1 && n <= 7 && b > a) (out[n] = out[n] || []).push([a, b]);
            });
            Object.keys(out).forEach(k => out[k].sort((x, y) => x[0] - y[0]));
            return out;
        }

        // Horas disponibles de un médico en una fecha (o el motivo por el que no hay)
        function slotsDe(id, f) {
            const dow = new Date(f + 'T00:00:00').getDay() || 7;
            let slots = [];
            if ((AUS[id] || []).includes(f)) return { slots: [], dow, msg: 'El médico no atiende en esa fecha (ausencia aprobada). Elige otra fecha.' };
            if (HM === null) {
                slots = DEFECTO.map(aMin);
            } else {
                const b = bloques(id), dias = Object.keys(b);
                if (!dias.length) return { slots: [], dow, msg: 'Este médico no tiene horarios registrados.' };
                if (!b[dow]) return { slots: [], dow, msg: 'No atiende ese día. Elige uno de estos: ' + dias.map(n => DIAS[n].toLowerCase()).join(', ') + '.' };
                b[dow].forEach(z => { for (let m = z[0]; m + PASO <= z[1]; m += PASO) slots.push(m); });
            }
            const tomadas = OCUP[id] || [];
            slots = slots.filter(m => !tomadas.includes(f + ' ' + aHora(m)));   // quita las horas ya ocupadas
            if (f === ymd(new Date())) {
                const n = new Date(), ahora = n.getHours() * 60 + n.getMinutes();
                slots = slots.filter(m => m > ahora);
            }
            slots = Array.from(new Set(slots)).sort((x, y) => x - y);
            return { slots, dow, msg: slots.length ? '' : 'Ya no quedan horarios disponibles en esa fecha.' };
        }

        const pAnt = $('#paso-antiguo'), pNuevo = $('#paso-nuevo'), pCita = $('#paso-cita');
        const radios = Array.from(form.querySelectorAll('input[name="tipo_paciente"]'));
        const medico = $('[data-tipo="medico"]'), medicoId = medico.querySelector('.bq-hid');
        const fecha = form.elements.fecha, hora = form.elements.hora;
        const aviso = $('#aviso-fecha'), panelH = $('#panel-horario'), listaH = $('#horario-lista');
        const camposNuevo = ['nombre_nuevo', 'ap_paterno_nuevo', 'ci_nuevo'].map(n => form.elements[n]);

        function pintarHorario(id) {
            listaH.textContent = '';
            panelH.hidden = !id || HM === null;
            if (panelH.hidden) return;
            const b = bloques(id), dias = Object.keys(b);
            if (!dias.length) { listaH.append(el('p', 'hz-vacio', 'Este médico no tiene horarios registrados.')); return; }
            dias.forEach(n => {
                const c = el('div', 'hz-dia'); c.dataset.dia = n;
                c.append(el('b', '', DIAS[n]), el('span', '', rango(b[n])));
                listaH.append(c);
            });
        }

        function actualizarHoras() {
            const previa = hora.value;
            const opt = (v, t) => { const o = el('option', '', t); o.value = v; return o; };
            hora.textContent = '';
            fecha.setCustomValidity('');
            aviso.classList.remove('err');
            listaH.querySelectorAll('.hz-dia').forEach(c => c.classList.remove('sel'));
            if (!medicoId.value) { hora.append(opt('', 'Elige primero un médico')); aviso.textContent = 'Elige un médico para ver cuándo atiende.'; return; }
            if (!fecha.value)    { hora.append(opt('', 'Elige una fecha')); aviso.textContent = ''; return; }
            const r = slotsDe(medicoId.value, fecha.value);
            const sel = listaH.querySelector('.hz-dia[data-dia="' + r.dow + '"]');
            if (sel) sel.classList.add('sel');
            if (r.msg) {
                fecha.setCustomValidity(r.msg);
                hora.append(opt('', 'Sin horarios'));
                aviso.textContent = r.msg; aviso.classList.add('err');
                return;
            }
            aviso.textContent = r.slots.length + ' hora(s) disponible(s) para esta fecha.';
            hora.append(opt('', 'Seleccionar hora'));
            r.slots.forEach(m => hora.append(opt(aHora(m) + ':00', aHora(m))));
            if (previa && Array.from(hora.options).some(o => o.value === previa)) hora.value = previa;
        }

        // Si la fecha actual no sirve para este médico, salta al próximo día en que atiende
        function irAlProximoDia() {
            if (!medicoId.value || !fecha.value) return;
            if (!slotsDe(medicoId.value, fecha.value).msg) return;
            const max = fecha.max ? new Date(fecha.max + 'T00:00:00') : null;
            const d = new Date(fecha.value + 'T00:00:00');
            for (let i = 0; i < 120; i++) {
                d.setDate(d.getDate() + 1);
                if (max && d > max) return;
                if (!slotsDe(medicoId.value, ymd(d)).msg) { fecha.value = ymd(d); return; }
            }
        }

        function setTipo(t, foco) {
            const nuevo = t === 'nuevo';
            radios.forEach(r => {
                r.checked = (r.value === t);
                r.closest('.tipo-card').classList.toggle('activo', r.checked);
            });
            if (nuevo) {
                // Al pasar a "nuevo" se descarta el paciente que se había elegido en la lista
                if (pAnt.querySelector('.bq-elegido').style.display !== 'none') pAnt.querySelector('.bq-quitar').click();
            } else {
                ['nombre_nuevo', 'ap_paterno_nuevo', 'ap_materno_nuevo', 'ci_nuevo'].forEach(n => { form.elements[n].value = ''; });
            }
            pNuevo.hidden = !nuevo;
            pAnt.hidden = nuevo;
            pCita.hidden = false;
            camposNuevo.forEach(x => { x.required = nuevo; });
            fecha.required = true; hora.required = true;
            if (foco !== false) (nuevo ? form.elements.nombre_nuevo : pAnt.querySelector('.bq-input')).focus();
        }
        window.setTipoPaciente = setTipo;

        radios.forEach(r => r.addEventListener('change', () => setTipo(r.value)));
        medico.addEventListener('bq:cambio', () => { pintarHorario(medicoId.value); irAlProximoDia(); actualizarHoras(); });
        fecha.addEventListener('input', actualizarHoras);
        fecha.addEventListener('change', actualizarHoras);
        form.addEventListener('submit', e => {
            if (!radios.some(r => r.checked)) e.preventDefault();
        });

        window.addEventListener('pageshow', () => {
            const ya = radios.find(r => r.checked);
            if (ya) setTipo(ya.value, false);
            pintarHorario(medicoId.value);
            actualizarHoras();
        });
        actualizarHoras();
    })();
    </script>
    <?php endif; ?>

    <?php if ($cita_editar): ?>
    <div class="card">
        <h2>Editar Cita</h2>
        <p style="margin-bottom:20px;"><strong>Paciente:</strong>
            <?= htmlspecialchars($cita_editar['nombre'] . ' ' . $cita_editar['apellido']) ?>
        </p>
        <form method="POST" action="index.php?controller=helper&action=editarCita" class="form-grid" id="form-editar-cita">
            <input type="hidden" name="cita_id" value="<?= $cita_editar['id'] ?>">
            <select name="medico" required>
                <option value="">Seleccionar Médico</option>
                <?php foreach ($medicos as $med): ?>
                    <option value="<?= $med['medico_id'] ?>" <?= ($med['medico_id'] == $cita_editar['medico_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($med['nombre'] . ' ' . $med['apellido']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="fecha" value="<?= htmlspecialchars($cita_editar['fecha']) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . CitaModel::DIAS_MAX_ANTICIPACION . ' days')) ?>" required>
            <select name="hora" required>
                <?php /* Se rehace en el navegador con las horas libres del médico; esta opción es solo el valor actual */ ?>
                <option value="<?= htmlspecialchars($cita_editar['hora']) ?>" selected><?= htmlspecialchars(substr($cita_editar['hora'], 0, 5)) ?></option>
            </select>
            <small id="editar-aviso" style="grid-column:1 / -1;color:var(--mut,#64748b);"></small>
            <textarea name="motivo" rows="3" maxlength="255"><?= htmlspecialchars($cita_editar['motivo'] ?? '') ?></textarea>
            <div style="grid-column: 1 / -1; display: flex; gap: 15px;">
                <button type="submit" class="btn-success">Guardar Cambios</button>
                <a href="index.php?controller=helper&action=index&tab=agenda&fecha_filtro=<?= htmlspecialchars($fecha_filtro) ?>"
                   style="padding:14px 28px; background:#6c757d; color:white; text-decoration:none; border-radius:8px;">
                    Cancelar
                </a>
            </div>
        </form>
        <?php
            $jf = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
            $edDatos = json_encode([
                'hm'    => (object)($horariosMedicos ?? []),
                'ocup'  => (object)($ocupadosMedicos ?? []),
                'aus'   => (object)($ausenciasMedicos ?? []),
                'actual'=> ['medico' => (string)$cita_editar['medico_id'], 'fecha' => (string)$cita_editar['fecha'],
                            'hora' => substr((string)$cita_editar['hora'], 0, 5)],
            ], $jf);
        ?>
        <script>
        // Editar cita: la hora solo ofrece los horarios libres del médico elegido en la fecha elegida
        (function () {
            const D = <?= $edDatos ?>;
            const form = document.getElementById('form-editar-cita');
            if (!form) return;
            const medico = form.elements.medico, fecha = form.elements.fecha, hora = form.elements.hora;
            const aviso = document.getElementById('editar-aviso');
            const PASO = 30;
            const aMin = t => { const p = String(t).split(':'); return (+p[0]) * 60 + (+p[1] || 0); };
            const aHora = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
            const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

            function libres(id, f) {
                const dow = new Date(f + 'T00:00:00').getDay() || 7;
                if ((D.aus[id] || []).includes(f)) return { s: [], msg: 'El médico no atiende en esa fecha (ausencia aprobada). Elige otra fecha.' };
                const bloques = (D.hm[id] || []).filter(r => +r.dia_semana === dow);
                if (!bloques.length) return { s: [], msg: 'El médico no atiende ese día de la semana. Elige otra fecha.' };
                let s = [];
                bloques.forEach(r => { for (let m = aMin(r.hora_inicio); m + PASO <= aMin(r.hora_fin); m += PASO) s.push(m); });
                const tomadas = D.ocup[id] || [];
                const esLaActual = h => String(id) === D.actual.medico && f === D.actual.fecha && h === D.actual.hora;
                s = s.filter(m => !tomadas.includes(f + ' ' + aHora(m)) || esLaActual(aHora(m)));
                if (f === ymd(new Date())) {
                    const n = new Date(), ahora = n.getHours() * 60 + n.getMinutes();
                    s = s.filter(m => m > ahora);
                }
                s = Array.from(new Set(s)).sort((a, b) => a - b);
                return { s, msg: s.length ? '' : 'Ya no quedan horarios disponibles en esa fecha.' };
            }

            function opt(v, t) { const o = document.createElement('option'); o.value = v; o.textContent = t; return o; }

            function pintar() {
                const previa = hora.value;
                hora.textContent = '';
                fecha.setCustomValidity('');
                aviso.textContent = '';
                if (!medico.value || !fecha.value) { hora.append(opt('', 'Elige médico y fecha')); return; }
                const r = libres(medico.value, fecha.value);
                if (r.msg) {
                    hora.append(opt('', 'Sin horarios'));
                    fecha.setCustomValidity(r.msg);
                    aviso.textContent = r.msg;
                    aviso.style.color = '#b91c1c';
                    return;
                }
                aviso.style.color = '';
                aviso.textContent = r.s.length + ' hora(s) disponible(s) para esta fecha.';
                hora.append(opt('', 'Seleccionar hora'));
                r.s.forEach(m => hora.append(opt(aHora(m) + ':00', aHora(m))));
                const objetivo = previa || (D.actual.hora + ':00');
                if (Array.from(hora.options).some(o => o.value === objetivo)) hora.value = objetivo;
            }

            medico.addEventListener('change', pintar);
            fecha.addEventListener('input', pintar);
            fecha.addEventListener('change', pintar);
            pintar();
        })();
        </script>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'agenda' || $tab === ''): ?>
    <div class="card">
        <h2>Agenda — <?= date('d/m/Y', strtotime($fecha_filtro)) ?></h2>
        <form method="GET" action="index.php" style="margin-bottom:25px; display:flex; gap:10px; align-items:center;">
            <input type="hidden" name="controller" value="helper">
            <input type="hidden" name="action"     value="index">
            <input type="hidden" name="tab"        value="agenda">
            <input type="date" name="fecha_filtro" value="<?= htmlspecialchars($fecha_filtro) ?>" style="width:auto;">
            <button type="submit" class="btn-primary" style="padding:10px 20px;">Ver</button>
            <a href="index.php?controller=helper&action=index&tab=agenda&fecha_filtro=<?= date('Y-m-d') ?>"
               class="btn-primary" style="padding:10px 20px; text-decoration:none;">Hoy</a>
        </form>
        <?php if (empty($listaCitas)): ?>
         <p>No hay citas programadas para esta fecha.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Hora</th><th>Paciente</th><th>CI</th><th>Médico</th>
                    <th>Motivo</th><th>Estado</th><th>Acciones</th>
                </tr>
                <?php foreach ($listaCitas as $c): ?>
                <tr>
                    <td><strong><?= substr($c['hora'], 0, 5) ?></strong></td>
                    <td><?= htmlspecialchars($c['paciente_nombre'] . ' ' . $c['paciente_apellido']) ?></td>
                    <td><?= htmlspecialchars($c['ci'] ?? '-') ?></td>
                    <td><?= htmlspecialchars(trim(($c['medico_nombre'] ?? '') . ' ' . ($c['medico_apellido'] ?? ''))) ?: 'Sin nombre' ?></td>

                    <td><?= htmlspecialchars($c['motivo'] ?: '-') ?></td>
                    <td><span class="estado <?= htmlspecialchars($c['estado']) ?>"><?= ucfirst(str_replace('_', ' ', $c['estado'])) ?></span></td>
                    <td>
                        <?php $editable = in_array($c['estado'], ['pendiente', 'confirmada'], true); ?>
                        <select onchange="cambiarEstado(<?= (int)$c['id'] ?>, this.value, '<?= htmlspecialchars($fecha_filtro) ?>')"
                                style="padding:6px; border-radius:6px; width:auto;" <?= $editable ? '' : 'disabled title="Estado final: no se puede cambiar"' ?>>
                            <option value="pendiente"  <?= $c['estado']=='pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                            <option value="confirmada" <?= $c['estado']=='confirmada' ? 'selected' : '' ?>>Confirmada</option>
                            <?php if ($c['estado']=='completada'): ?><option value="completada" selected>Completada</option><?php endif; ?>
                            <option value="cancelada"  <?= $c['estado']=='cancelada'  ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                        <a href="index.php?controller=helper&action=index&editar=<?= $c['id'] ?>&tab=agenda&fecha_filtro=<?= htmlspecialchars($fecha_filtro) ?>"
                           class="btn-warning" style="padding:6px 12px; font-size:13px; text-decoration:none;">Editar</a>
                        <a href="index.php?controller=helper&action=ficha&id=<?= $c['id'] ?>"
                           target="_blank" class="btn-primary" style="padding:6px 12px; font-size:13px; text-decoration:none;">Ficha</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'fichas'): ?>
    <div class="card">
        <h2>Fichas de Atención</h2>
        <?php if (empty($listaCitas)): ?>
            <p>No hay citas disponibles hoy.</p>
        <?php else: ?>
            <table>
                <tr><th>Hora</th><th>Paciente</th><th>Médico</th><th>Estado</th><th>Acción</th></tr>
                <?php foreach ($listaCitas as $c): ?>
                <tr>
                    <td><?= substr($c['hora'], 0, 5) ?></td>
                    <td><?= htmlspecialchars($c['paciente_nombre'] . ' ' . $c['paciente_apellido']) ?></td>
                    <td><?= htmlspecialchars(trim(($c['medico_nombre'] ?? '') . ' ' . ($c['medico_apellido'] ?? ''))) ?: 'Sin nombre' ?></td>
                    <td><span class="estado <?= htmlspecialchars($c['estado']) ?>"><?= ucfirst(str_replace('_', ' ', $c['estado'])) ?></span></td>
                    <td>
                        <a href="index.php?controller=helper&action=ficha&id=<?= $c['id'] ?>"
                           target="_blank" class="btn-primary" style="padding:6px 12px; font-size:13px; text-decoration:none;">
                            Generar Ficha
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'reportes'): ?>
    <div class="card">
                <h2>Reporte de Fichas Emitidas</h2>

        <form method="GET" action="index.php" class="form-grid" style="margin-bottom:20px;">
            <input type="hidden" name="controller" value="helper">
            <input type="hidden" name="action" value="index">
            <input type="hidden" name="tab" value="reportes">

            <input type="text" name="q" placeholder="Buscar por nombre, apellido o CI"
                   value="<?= htmlspecialchars($filtros['q']) ?>">

            <select name="medico_id">
                <option value="">Todos los médicos</option>
                <?php foreach ($medicos as $med): ?>
                    <option value="<?= $med['medico_id'] ?>"
                        <?= ($filtros['medico_id'] == $med['medico_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($med['nombre'] . ' ' . $med['apellido']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

             <div>
                <small style="color:#666; display:block; margin-bottom:4px;">Desde</small>
                <input type="date" name="fecha_desde"
                       value="<?= htmlspecialchars($filtros['fecha_desde']) ?>">
            </div>
            <div>
                <small style="color:#666; display:block; margin-bottom:4px;">Hasta</small>
                <input type="date" name="fecha_hasta"
                       value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>">
            </div>

            <select name="tipo">
                <option value="">Nuevos y antiguos</option>
                <option value="Nuevo"   <?= $filtros['tipo'] === 'Nuevo'   ? 'selected' : '' ?>>Solo nuevos</option>
                <option value="Antiguo" <?= $filtros['tipo'] === 'Antiguo' ? 'selected' : '' ?>>Solo antiguos</option>
            </select>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn-success">Filtrar</button>
                <a href="index.php?controller=helper&action=index&tab=reportes"
                   style="padding:10px 16px; text-decoration:none; color:#555;">Limpiar</a>
            </div>
        </form>

        <?php
            $cNuevos = 0; $cAntiguos = 0; $porMedico = [];
            foreach ($reporteFichas as $r) {
                if (($r['tipo_usuario'] ?? '') === 'Nuevo') $cNuevos++; else $cAntiguos++;
                $nm = trim(($r['medico_nombre'] ?? '') . ' ' . ($r['medico_apellido'] ?? '')) ?: 'Sin nombre';
                $porMedico[$nm] = ($porMedico[$nm] ?? 0) + 1;
            }
            arsort($porMedico);
        ?>
        <?php if (!empty($reporteFichas)): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:20px; margin-bottom:25px;">
            <div style="border:1px solid #e5e7eb; border-radius:10px; padding:15px;">
                <h3 style="font-size:16px; margin-bottom:10px;">Pacientes nuevos vs. antiguos</h3>
                <div style="position:relative; height:280px;"><canvas id="pieTipo"></canvas></div>
            </div>
            <div style="border:1px solid #e5e7eb; border-radius:10px; padding:15px;">
                <h3 style="font-size:16px; margin-bottom:10px;">Fichas por médico</h3>
                <div style="position:relative; height:280px;"><canvas id="pieMedicos"></canvas></div>
            </div>
        </div>
        <?php endif; ?>

        <p style="margin-bottom:12px;"><strong><?= count($reporteFichas) ?></strong> ficha(s) encontrada(s)</p>

        <a href="index.php?controller=helper&action=exportarReportePDF&q=<?= urlencode($filtros['q']) ?>&medico_id=<?= (int)$filtros['medico_id'] ?>&fecha_desde=<?= urlencode($filtros['fecha_desde']) ?>&fecha_hasta=<?= urlencode($filtros['fecha_hasta']) ?>&tipo=<?= urlencode($filtros['tipo']) ?>"
           target="_blank"
           class="btn btn-danger mb-3">
           Generar Reporte PDF
        </a>
        
        <?php if (empty($reporteFichas)): ?>
            <p>No existen fichas generadas.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                     <th>CI</th>
                    <th>Fecha Cita</th>
                    <th>Hora</th>
                    <th>Fecha Emisión</th>
                   <th>Tipo</th>
</tr>

<?php foreach ($reporteFichas as $r): ?>

<tr>

    <td><?= $r['id'] ?></td>

    <td>
        <?= htmlspecialchars(
            $r['paciente_nombre'] . ' ' .
            $r['paciente_apellido']
        ) ?>
    </td>

    <td>
        <?= htmlspecialchars(
            $r['medico_nombre'] . ' ' .
            $r['medico_apellido']
        ) ?>
    </td>

    <td>
        <?= htmlspecialchars($r['ci']) ?>
    </td>

    <td>
        <?= htmlspecialchars($r['fecha']) ?>
    </td>

    <td>
        <?= substr($r['hora'], 0, 5) ?>
    </td>

    <td>
        <?= htmlspecialchars($r['creado_en']) ?>
    </td>

    <td>
        <?= htmlspecialchars($r['tipo_usuario']) ?>
    </td>

</tr>




                <?php endforeach; ?>

            </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<?php if ($tab === 'reportes' && !empty($reporteFichas)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
function crearPastel(id, labels, data, colors) {
    const el = document.getElementById(id);
    if (!el) return;
    new Chart(el, {
        type: 'pie',
        data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderColor: '#fff', borderWidth: 2 }] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: function (ctx) {
                    const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                    const pct = total ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                    return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                } } }
            }
        }
    });
}
crearPastel('pieTipo', ['Nuevos', 'Antiguos'], [<?= (int)$cNuevos ?>, <?= (int)$cAntiguos ?>], ['#198754', '#0d6efd']);
crearPastel('pieMedicos', <?= json_encode(array_keys($porMedico)) ?>, <?= json_encode(array_values($porMedico)) ?>,
    ['#0d6efd','#198754','#ffc107','#dc3545','#6f42c1','#fd7e14','#0dcaf0','#d63384','#6c757d','#20c997']);
</script>
<?php endif; ?>
<script>
function cambiarEstado(citaId, nuevoEstado, fecha) {
    if (confirm('¿Cambiar el estado de esta cita a "' + nuevoEstado + '"?')) {
        window.location.href = 'index.php?controller=helper&action=cambiarEstado&id=' + citaId + '&estado=' + nuevoEstado + '&fecha=' + fecha;
    } else {
        location.reload();
    }
}
</script>
<script>
(function () {
    const norm = t => (t || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const soloCI = t => norm(t).replace(/[^a-z0-9]/g, '');

    function iniciar(raiz) {
        const q = sel => raiz.querySelector(sel);
        const inp = q('.bq-input'), btn = q('.bq-btn'), hid = q('.bq-hid'), fila = q('.bq-fila'),
              elegido = q('.bq-elegido'), txt = q('.bq-elegido-txt'), quitar = q('.bq-quitar'),
              panel = q('.bq-panel'), ayuda = q('.bq-ayuda'), lista = q('.bq-lista'),
              vacio = q('.bq-vacio'), error = q('.bq-error');
        const items = [...lista.querySelectorAll('.bq-item')];
        const esPaciente = raiz.dataset.tipo === 'paciente', plural = raiz.dataset.plural || 'registros';
        const TOTAL = items.length;
        let activo = -1, visibles = [];
        const avisar = () => raiz.dispatchEvent(new CustomEvent('bq:cambio', { detail: { id: hid.value } }));

        function resaltar(el, texto, t) {
            el.textContent = '';
            const i = t ? norm(texto).indexOf(t) : -1;
            if (i < 0) { el.textContent = texto; return; }
            el.append(texto.slice(0, i));
            const m = document.createElement('mark');
            m.style.cssText = 'background:var(--tint-b);color:inherit;border-radius:4px;padding:0 1px;';
            m.textContent = texto.slice(i, i + t.length);
            el.append(m, texto.slice(i + t.length));
        }
        function filtrar() {
            const t = norm(inp.value).trim(), tci = soloCI(inp.value);
            const datos = items.map(li => ({ li, nombre: li.dataset.nombre, clave: li.dataset.clave, extra: li.dataset.extra }));
            const ok = datos.filter(d => !t || norm(d.nombre).includes(t) || norm(d.clave).includes(t) ||
                                         (esPaciente && tci && soloCI(d.clave).includes(tci)));
            const empieza = d => esPaciente && tci ? soloCI(d.clave).startsWith(tci)
                                                    : norm(d.nombre).split(' ').some(w => w.startsWith(t));
            if (t) ok.sort((a, b) => (empieza(b) - empieza(a)) || a.nombre.localeCompare(b.nombre));
            return { t, datos, ok };
        }
        function marcar(i) {
            activo = i;
            visibles.forEach((li, k) => li.style.background = (k === i) ? 'var(--tint)' : '');
            if (visibles[i]) visibles[i].scrollIntoView({ block: 'nearest' });
        }
        function pintar() {
            const { t, datos, ok } = filtrar();
            const set = new Set(ok.map(d => d.li));
            datos.forEach(d => { d.li.style.display = set.has(d.li) ? 'flex' : 'none'; });
            ok.forEach(d => {
                lista.insertBefore(d.li, vacio);
                resaltar(d.li.querySelector('.bq-n'), (esPaciente ? '' : 'Dr(a). ') + d.nombre, esPaciente ? t : '');
                resaltar(d.li.querySelector('.bq-c'), d.extra, t);
            });
            visibles = ok.map(d => d.li);
            marcar(-1);
            if (TOTAL) {
                vacio.style.display = ok.length ? 'none' : 'block';
                const v = q('.bq-vacio-txt'); if (v) v.textContent = inp.value.trim();
                ayuda.textContent = ok.length
                    ? 'Mostrando ' + ok.length + ' de ' + TOTAL + ' ' + plural + ' — haz clic en uno para seleccionarlo.' : '';
            }
        }
        function elegir(li) {
            hid.value = li.dataset.id;
            txt.textContent = (esPaciente ? '' : 'Dr(a). ') + li.dataset.nombre + ' · ' + li.dataset.extra;
            elegido.style.display = 'flex'; fila.style.display = 'none'; panel.style.display = 'none';
            if (error) error.style.display = 'none';
            avisar();
        }
        function limpiar() {
            hid.value = ''; inp.value = ''; fila.style.display = '';
            elegido.style.display = 'none'; panel.style.display = '';
            pintar(); inp.focus();
            avisar();
        }
        items.forEach(li => {
            li.addEventListener('click', () => elegir(li));
            li.addEventListener('mouseenter', () => marcar(visibles.indexOf(li)));
        });
        const usar = q('.bq-usar-ci');
        if (usar) usar.addEventListener('click', e => {
            e.preventDefault();
            if (window.setTipoPaciente) window.setTipoPaciente('nuevo', false);
            const ci = document.querySelector('input[name="ci_nuevo"]');
            if (ci && /^[0-9]/.test(inp.value.trim())) ci.value = inp.value.trim();
            const nom = document.querySelector('input[name="nombre_nuevo"]'); if (nom) nom.focus();
        });
        inp.addEventListener('input', pintar);
        inp.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); marcar(Math.min(activo + 1, visibles.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activo - 1, 0)); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                const li = visibles[activo >= 0 ? activo : (visibles.length === 1 ? 0 : -1)];
                if (li) elegir(li);
            }
        });
        btn.addEventListener('click', () => { pintar(); if (visibles.length) marcar(0); else inp.focus(); lista.scrollTop = 0; });
        quitar.addEventListener('click', limpiar);
        pintar();
        window.addEventListener('pageshow', pintar);

        // Médico obligatorio: el campo oculto no se valida solo
        if (raiz.dataset.requerido) {
            const form = raiz.closest('form');
            if (form) form.addEventListener('submit', e => {
                if (raiz.closest('[hidden]')) return;
                if (!hid.value) {
                    e.preventDefault();
                    if (error) error.style.display = 'block';
                    raiz.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    inp.focus();
                }
            });
        }
    }
    document.querySelectorAll('[data-buscador]').forEach(iniciar);
})();
</script>
</body>
</html>