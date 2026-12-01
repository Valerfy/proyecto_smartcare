/**
 * SmartCare — utilidades clínicas del formulario de consulta
 *  1) clasificarPresion(): indica si la presión arterial está baja / normal / alta
 *  2) TagInput: campo con sugerencias (autocompletado) + escritura manual, en "chips"
 * No requiere librerías externas.
 */
(function () {
  'use strict';

  /* ───────────── 1) Presión arterial ───────────── */
  // Clasificación orientativa (guías AHA/ESC). La decisión clínica siempre es del médico.
  window.clasificarPresion = function (texto) {
    const m = /^\s*(\d{2,3})\s*\/\s*(\d{2,3})/.exec(texto || '');
    if (!m) return null;
    const s = parseInt(m[1], 10), d = parseInt(m[2], 10);
    if (s <= d || s < 50 || s > 260 || d < 30 || d > 160)
      return { nivel: 'invalida', clase: 'secondary', etiqueta: 'Valores inconsistentes', detalle: 'Revisa: la sistólica debe ser mayor que la diastólica.' };
    if (s >= 180 || d >= 120)
      return { nivel: 'alta', clase: 'danger', etiqueta: 'ALTA — crisis hipertensiva', detalle: 'Requiere atención inmediata.' };
    if (s >= 140 || d >= 90)
      return { nivel: 'alta', clase: 'danger', etiqueta: 'ALTA — hipertensión etapa 2', detalle: 'Sistólica ≥ 140 o diastólica ≥ 90.' };
    if (s >= 130 || d >= 80)
      return { nivel: 'alta', clase: 'warning', etiqueta: 'ALTA — hipertensión etapa 1', detalle: 'Sistólica 130–139 o diastólica 80–89.' };
    if (s >= 120)
      return { nivel: 'elevada', clase: 'warning', etiqueta: 'Elevada', detalle: 'Sistólica 120–129 con diastólica < 80.' };
    if (s < 90 || d < 60)
      return { nivel: 'baja', clase: 'info', etiqueta: 'BAJA — hipotensión', detalle: 'Sistólica < 90 o diastólica < 60.' };
    return { nivel: 'normal', clase: 'success', etiqueta: 'Normal', detalle: 'Dentro del rango esperado (90–119 / 60–79).' };
  };

  function iniciarPresion(input) {
    const out = document.getElementById(input.dataset.indicador);
    if (!out) return;
    const pintar = () => {
      const r = window.clasificarPresion(input.value);
      if (!r) { out.innerHTML = ''; return; }
      out.innerHTML = '<span class="badge text-bg-' + r.clase + '">' + r.etiqueta + '</span> ' +
                      '<small class="text-muted">' + r.detalle + '</small>';
    };
    input.addEventListener('input', pintar);
    pintar();
  }

  /* ───────────── 2) Campo con sugerencias ───────────── */
  const norm = s => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                      .replace(/[-_]/g, ' ').replace(/\s+/g, ' ').trim();
  const prohibidos = /[^\p{L}\p{N} .,;:()\/%+\-°ºª'"¿?¡!]/gu; // mismos caracteres que acepta el servidor
  const esc = s => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function TagInput(root) {
    const catalogo = (window.CATALOGO_CLINICO || {})[root.dataset.catalogo] || [];
    const maxItem  = parseInt(root.dataset.maxItem || '150', 10);
    const maxTotal = 600;
    const hidden   = root.querySelector('input[type=hidden]');
    const box      = root.querySelector('.ti-box');
    const input    = root.querySelector('.ti-input');
    const list     = root.querySelector('.ti-list');
    const aviso    = root.querySelector('.ti-aviso');
    let tags = [], activo = -1, sugerencias = [];

    const sync = () => { hidden.value = tags.join(', '); };
    const msg = t => { aviso.textContent = t || ''; };

    function render() {
      box.querySelectorAll('.ti-chip').forEach(n => n.remove());
      tags.forEach((t, i) => {
        const chip = document.createElement('span');
        chip.className = 'ti-chip';
        chip.innerHTML = '<span></span><button type="button" aria-label="Quitar">&times;</button>';
        chip.firstChild.textContent = t;
        chip.lastChild.addEventListener('click', () => { tags.splice(i, 1); sync(); render(); input.focus(); });
        box.insertBefore(chip, input);
      });
    }

    function agregar(texto) {
      texto = (texto || '').replace(prohibidos, '').replace(/[,;]+/g, ' ').replace(/\s+/g, ' ').trim();
      if (!texto) return false;
      if (texto.length < 3)        { msg('Escribe al menos 3 caracteres.'); return false; }
      if (texto.length > maxItem)  { msg('Máximo ' + maxItem + ' caracteres por elemento.'); return false; }
      if (tags.some(t => norm(t) === norm(texto))) { msg('Ya está en la lista.'); input.value = ''; return true; }
      if ((tags.join(', ') + ', ' + texto).length > maxTotal) { msg('Se alcanzó el máximo de ' + maxTotal + ' caracteres.'); return false; }
      tags.push(texto); sync(); render(); msg(''); input.value = ''; cerrar();
      return true;
    }

    function cerrar() { list.hidden = true; activo = -1; }

    function buscar() {
      const q = norm(input.value);
      if (!q) { cerrar(); return; }
      const usados = new Set(tags.map(norm));
      // Orden: 1º el nombre empieza igual, 2º la categoría empieza igual, 3º lo contiene
      const porNombre = [], porCategoria = [], contiene = [];
      catalogo.forEach(([n, c]) => {
        if (usados.has(norm(n))) return;
        const nn = norm(n), cc = norm(c);
        if (nn.startsWith(q)) porNombre.push([n, c]);
        else if (cc.split(' ').some(p => p.startsWith(q))) porCategoria.push([n, c]);
        else if (nn.includes(q) || cc.includes(q)) contiene.push([n, c]);
      });
      sugerencias = porNombre.concat(porCategoria, contiene).slice(0, 10);
      list.innerHTML = '';
      sugerencias.forEach(([n, c], i) => {
        const li = document.createElement('li');
        li.innerHTML = '<span>' + esc(n) + '</span><small>' + esc(c) + '</small>';
        li.addEventListener('mousedown', e => { e.preventDefault(); agregar(n); input.focus(); });
        li.addEventListener('mousemove', () => marcar(i));
        list.appendChild(li);
      });
      // opción para añadir exactamente lo escrito
      const raw = input.value.trim();
      if (raw.length >= 3 && !sugerencias.some(([n]) => norm(n) === q)) {
        const li = document.createElement('li');
        li.className = 'ti-manual';
        li.innerHTML = '<span>Añadir “' + esc(raw) + '”</span><small>escrito manualmente</small>';
        li.addEventListener('mousedown', e => { e.preventDefault(); agregar(raw); input.focus(); });
        list.appendChild(li);
        sugerencias.push([raw, '']);
      }
      activo = -1;
      list.hidden = !list.children.length;
    }

    function marcar(i) {
      activo = i;
      [...list.children].forEach((li, k) => li.classList.toggle('activo', k === i));
    }

    input.addEventListener('input', () => {
      input.value = input.value.replace(prohibidos, '');
      if (/[,;]$/.test(input.value)) { agregar(input.value); return; }
      msg(''); buscar();
    });

    input.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) buscar(); marcar(Math.min(activo + 1, list.children.length - 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activo - 1, 0)); }
      else if (e.key === 'Enter' || e.key === 'Tab') {
        if (e.key === 'Tab' && !input.value.trim()) return;      // Tab normal si no hay texto
        if (e.key === 'Enter') e.preventDefault();                // no enviar el formulario
        if (activo >= 0 && sugerencias[activo]) { e.preventDefault(); agregar(sugerencias[activo][0]); }
        else if (input.value.trim()) { e.preventDefault(); agregar(input.value); }
      }
      else if (e.key === 'Escape') cerrar();
      else if (e.key === 'Backspace' && !input.value && tags.length) { tags.pop(); sync(); render(); }
    });

    input.addEventListener('blur', () => { setTimeout(() => { if (input.value.trim()) agregar(input.value); cerrar(); }, 120); });
    box.addEventListener('click', () => input.focus());

    // Valores iniciales (por ejemplo, al volver con errores de validación)
    (hidden.value || '').split(/[\r\n,;]+/).map(s => s.trim()).filter(Boolean).forEach(t => tags.push(t));
    sync(); render();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-indicador]').forEach(iniciarPresion);
    document.querySelectorAll('.tag-input').forEach(TagInput);
    // Evita que Enter en el campo de presión envíe el formulario sin querer
  });
})();
