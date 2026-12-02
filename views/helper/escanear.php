<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Escanear ficha</title>
<link rel="stylesheet" href="../assets/css/styles_helper.css">    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body>
<div class="card">
  <h2>Escanear ficha del paciente</h2>
  <video id="video" style="width:100%;max-width:420px;border-radius:12px" muted playsinline></video>
  <p id="estado-cam" style="margin:8px 0">Apunta la cámara al código QR de la ficha.</p>
  <div id="resultado" style="margin:10px 0;font-weight:600"></div>
  <button type="button" id="otra" class="btn-primary" style="display:none;margin-bottom:12px">Escanear otra ficha</button>
  <form id="manual" style="margin:12px 0">
    <input id="nro" inputmode="numeric" maxlength="10" pattern="\d{1,10}" required
           placeholder="O escribe el N° de ficha (ej: 12)">
    <button type="submit" class="btn-primary">Buscar</button>
  </form>
  <a href="index.php?controller=helper&action=index&tab=agenda" class="btn btn-back">← Regresar al Panel</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js"></script>
<script>
const lector = new ZXing.BrowserQRCodeReader();
const out = document.getElementById('resultado');
const cam = document.getElementById('estado-cam');
const otra = document.getElementById('otra');

function mostrar(d) {
  out.textContent = '';
  if (!d.ok) { out.textContent = d.msg; return; }
  out.textContent = `Ficha ${d.id}: ${d.paciente} con ${d.medico}, ${d.fecha} ${d.hora} (estado: ${d.estado}). `;
  if (d.puede_confirmar) {
    const a = document.createElement('a');
    a.className = 'btn-primary'; a.textContent = 'Confirmar llegada';
    a.href = `index.php?controller=helper&action=cambiarEstado&id=${d.id}&estado=confirmada&fecha=${d.fecha_iso}`;
    out.appendChild(a);
  } else {
    const aviso = document.createElement('strong');
    aviso.textContent = d.es_hoy ? 'No se puede confirmar: la cita está ' + d.estado + '.'
                                 : 'Esta ficha no es de hoy.';
    out.appendChild(aviso);
  }
}

async function buscar(codigo) {
  out.textContent = 'Buscando…';
  try {
    const r = await fetch('index.php?controller=helper&action=buscarFicha&codigo=' + encodeURIComponent(codigo));
    mostrar(await r.json());
  } catch (_) { out.textContent = 'No se pudo consultar la ficha. Revisa la conexión.'; }
}

function iniciar() {
  otra.style.display = 'none';
  cam.textContent = 'Apunta la cámara al código QR de la ficha.';
  lector.decodeFromVideoDevice(null, 'video', (res) => {
    if (!res) return;                 // todavía no ve ningún QR
    lector.reset();                   // se detiene al primer acierto
    otra.style.display = '';
    cam.textContent = 'QR leído.';
    buscar(res.getText());
  }).catch(() => { cam.textContent = 'No se pudo abrir la cámara. Dale permiso al navegador o escribe el N° de ficha.'; });
}

otra.addEventListener('click', () => { out.textContent = ''; iniciar(); });
const codigoUrl = new URLSearchParams(location.search).get('codigo');
document.getElementById('manual').addEventListener('submit', (e) => {
  e.preventDefault();
  buscar('FICHA-' + document.getElementById('nro').value.trim());
});
if (codigoUrl) {                       // llegó desde el QR escaneado con el celular
  cam.textContent = 'Ficha recibida desde el QR.';
  otra.style.display = '';
  buscar(codigoUrl);
} else if (!window.isSecureContext && location.hostname !== 'localhost') {
  cam.textContent = 'El navegador bloquea la cámara en conexiones http. Usa el N° de ficha o abre el sistema en https/localhost.';
} else {
  iniciar();
}
</script>
</body></html>