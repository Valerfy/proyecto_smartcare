/* FASE 3-A · Ventana flotante «Historial del paciente» (Mis pacientes).
   Pide el historial a index.php?controller=medico&action=historialPaciente&paciente_id=N (JSON).
   Todo el texto proveniente del servidor se inserta con textContent (nunca innerHTML): no hay XSS. */
(function () {
    'use strict';

    var modalEl = document.getElementById('modalHistorialPaciente');
    if (!modalEl) return;
    var modal    = new bootstrap.Modal(modalEl);
    var cuerpo   = document.getElementById('hpCuerpo');
    var subtit   = document.getElementById('hpSubtitulo');
    var tabsWrap = document.getElementById('hpTabs');
    var datos = null, tabActual = 'resumen', controlador = null, ultimoId = null, ultimoNombre = '';

    function el(tag, cls, txt) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (txt !== undefined && txt !== null) e.textContent = txt;
        return e;
    }
    function add(parent) { for (var i = 1; i < arguments.length; i++) if (arguments[i]) parent.appendChild(arguments[i]); return parent; }
    function vacio(msg, icono) {
        var d = el('div', 'hp-vacio');
        add(d, el('i', 'bi ' + (icono || 'bi-inbox')), el('div', null, msg));
        return d;
    }
    function badge(txt, clase) { return el('span', 'badge rounded-pill text-bg-' + clase, txt); }
    function fila(label, valor) {
        var r = el('div', 'hp-dato');
        add(r, el('span', 'hp-dato-l', label), el('span', 'hp-dato-v', (valor === null || valor === undefined || valor === '') ? '—' : String(valor)));
        return r;
    }
    function bloque(titulo, icono) {
        var s = el('section', 'hp-seccion');
        var h = el('h6', 'hp-seccion-t');
        add(h, el('i', 'bi ' + icono + ' me-2'), document.createTextNode(titulo));
        s.appendChild(h);
        return s;
    }

    /* ---------- estados: cargando / error ---------- */
    function mostrarCargando() {
        tabsWrap.hidden = true;
        cuerpo.textContent = '';
        var d = el('div', 'hp-estado');
        var sp = el('div', 'spinner-border text-success'); sp.setAttribute('role', 'status');
        add(sp, el('span', 'visually-hidden', 'Cargando…'));
        add(d, sp, el('div', 'mt-3 text-muted', 'Cargando historial clínico…'));
        cuerpo.appendChild(d);
    }
    function mostrarError(msg, reintentar) {
        tabsWrap.hidden = true;
        cuerpo.textContent = '';
        var d = el('div', 'hp-estado');
        var a = el('div', 'alert alert-danger text-start mb-3'); a.setAttribute('role', 'alert');
        add(a, el('i', 'bi bi-exclamation-triangle-fill me-2'), document.createTextNode(msg));
        add(d, a);
        if (reintentar) {
            var b = el('button', 'btn btn-sm btn-outline-secondary', 'Reintentar');
            b.type = 'button';
            b.addEventListener('click', function () { cargar(ultimoId, ultimoNombre); });
            d.appendChild(b);
        }
        cuerpo.appendChild(d);
    }

    /* ---------- paneles ---------- */
    function panelResumen(d) {
        var w = el('div');
        var p = d.paciente, s = d.resumen;
        var s1 = bloque('Datos del paciente', 'bi-person-vcard');
        var g = el('div', 'hp-grid');
        add(g, fila('Nombre', p.nombre), fila('CI', p.ci), fila('Edad', p.edad !== null ? p.edad + ' años' : null),
               fila('Teléfono', p.telefono), fila('Grupo sanguíneo', p.tipo_sangre));
        s1.appendChild(g); w.appendChild(s1);

        var s2 = bloque('Antecedentes registrados', 'bi-heart-pulse');
        var lista = function (titulo, items, clase) {
            var c = el('div', 'mb-2');
            c.appendChild(el('div', 'hp-dato-l mb-1', titulo));
            if (!items.length) c.appendChild(el('span', 'text-muted small', 'Sin registros'));
            else { var f = el('div', 'd-flex flex-wrap gap-1'); items.forEach(function (i) { f.appendChild(badge(i, clase)); }); c.appendChild(f); }
            return c;
        };
        add(s2, lista('Enfermedades', d.antecedentes.enfermedades, 'secondary'), lista('Alergias', d.antecedentes.alergias, 'danger'));
        w.appendChild(s2);

        var s3 = bloque('Tu actividad con este paciente', 'bi-clipboard2-pulse');
        var g3 = el('div', 'hp-grid');
        add(g3, fila('Consultas registradas', s.total_consultas), fila('Consultas atendidas', s.atendidas),
                fila('Última atención', s.ultima_atencion), fila('Tratamientos', d.tratamientos.length));
        s3.appendChild(g3);
        if (s.limitado) s3.appendChild(el('div', 'small text-muted mt-2', 'Se muestran las consultas más recientes.'));
        w.appendChild(s3);
        return w;
    }

    function panelConsultas(d) {
        if (!d.consultas.length) return vacio('Aún no hay consultas registradas con este paciente.', 'bi-calendar-x');
        var w = el('div', 'hp-lista');
        d.consultas.forEach(function (c) {
            var card = el('article', 'hp-item');
            var cab = el('div', 'd-flex justify-content-between align-items-start gap-2 flex-wrap');
            var izq = el('div');
            add(izq, el('div', 'fw-bold', c.fecha + ' · ' + c.hora), el('div', 'small text-muted', c.motivo ? 'Motivo: ' + c.motivo : 'Sin motivo indicado'));
            var clase = c.estado === 'completada' ? 'success' : (c.estado === 'cancelada' ? 'danger' : (c.estado === 'confirmada' ? 'info' : 'warning'));
            add(cab, izq, badge(c.estado_etiqueta, clase));
            card.appendChild(cab);
            if (c.diagnostico) {
                var dx = el('div', 'mt-2'); add(dx, el('span', 'hp-dato-l', 'Diagnóstico'), el('div', 'hp-texto', c.diagnostico)); card.appendChild(dx);
            } else if (c.estado === 'completada') {
                card.appendChild(el('div', 'small text-muted mt-2', 'Atendida sin diagnóstico registrado.'));
            }
            var v = el('div', 'd-flex flex-wrap gap-3 mt-2 small');
            if (c.presion) { var pr = el('span'); add(pr, document.createTextNode('Presión: ' + c.presion + ' '), c.presion_etiqueta ? badge(c.presion_etiqueta, c.presion_clase) : null); v.appendChild(pr); }
            if (c.peso)  v.appendChild(el('span', null, 'Peso: ' + c.peso + ' kg'));
            if (c.talla) v.appendChild(el('span', null, 'Talla: ' + c.talla + ' m'));
            if (v.childNodes.length) card.appendChild(v);
            w.appendChild(card);
        });
        return w;
    }

    function panelTratamientos(d) {
        if (!d.tratamientos.length) return vacio('No hay tratamientos indicados por ti para este paciente.', 'bi-bandaid');
        var w = el('div', 'hp-lista');
        d.tratamientos.forEach(function (t) {
            var card = el('article', 'hp-item');
            var cab = el('div', 'd-flex justify-content-between align-items-start gap-2');
            add(cab, el('div', 'fw-semibold hp-texto', t.descripcion),
                badge(t.estado.charAt(0).toUpperCase() + t.estado.slice(1), t.estado === 'activo' ? 'success' : (t.estado === 'completado' ? 'secondary' : 'warning')));
            card.appendChild(cab);
            var f = el('div', 'd-flex flex-wrap gap-3 mt-1 small text-muted');
            add(f, el('span', null, 'Inicio: ' + (t.inicio || '—')));
            if (t.fin_prevista) f.appendChild(el('span', null, 'Fin previsto: ' + t.fin_prevista));
            if (t.proximo_control) f.appendChild(el('span', null, 'Próximo control: ' + t.proximo_control));
            card.appendChild(f);
            if (t.motivo_cierre) card.appendChild(el('div', 'small mt-1', 'Motivo de cierre: ' + t.motivo_cierre));
            if (t.seguimientos.length) {
                var sg = el('div', 'hp-seg');
                sg.appendChild(el('div', 'hp-dato-l mb-1', 'Seguimientos'));
                t.seguimientos.forEach(function (s) {
                    var r = el('div', 'small mb-1');
                    add(r, el('strong', null, s.fecha + ' · ' + s.evolucion + ': '), document.createTextNode(s.nota));
                    sg.appendChild(r);
                });
                card.appendChild(sg);
            }
            w.appendChild(card);
        });
        return w;
    }

    function panelMedicamentos(d) {
        if (!d.medicamentos.length) return vacio('No hay medicamentos prescritos en tus consultas con este paciente.', 'bi-capsule');
        var w = el('div', 'hp-lista');
        d.medicamentos.forEach(function (m) {
            var card = el('article', 'hp-item');
            card.appendChild(el('div', 'fw-bold mb-1', 'Consulta del ' + m.fecha));
            if (m.medicamentos.length) {
                var f = el('div', 'd-flex flex-wrap gap-1');
                m.medicamentos.forEach(function (n) { f.appendChild(badge(n, 'primary')); });
                card.appendChild(f);
            }
            if (m.receta) { var r = el('div', 'mt-2'); add(r, el('span', 'hp-dato-l', 'Indicaciones de la receta'), el('div', 'hp-texto', m.receta)); card.appendChild(r); }
            w.appendChild(card);
        });
        return w;
    }

    function panelObservaciones(d) {
        if (!d.observaciones.length) return vacio('No hay observaciones médicas registradas.', 'bi-chat-left-text');
        var w = el('div', 'hp-lista');
        d.observaciones.forEach(function (o) {
            var card = el('article', 'hp-item');
            add(card, el('div', 'small text-muted mb-1', o.fecha + ' · ' + o.origen), el('div', 'hp-texto', o.texto));
            w.appendChild(card);
        });
        return w;
    }

    var paneles = { resumen: panelResumen, consultas: panelConsultas, tratamientos: panelTratamientos,
                    medicamentos: panelMedicamentos, observaciones: panelObservaciones };

    function pintar() {
        cuerpo.textContent = '';
        cuerpo.appendChild(paneles[tabActual](datos));
        cuerpo.scrollTop = 0;
        modalEl.querySelectorAll('[data-hp-tab]').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-hp-tab') === tabActual);
        });
    }

    modalEl.querySelectorAll('[data-hp-tab]').forEach(function (b) {
        b.addEventListener('click', function () { if (!datos) return; tabActual = b.getAttribute('data-hp-tab'); pintar(); });
    });

    /* ---------- carga ---------- */
    function cargar(id, nombre) {
        if (controlador) controlador.abort();               // evita que una respuesta lenta pise a una más nueva
        controlador = ('AbortController' in window) ? new AbortController() : null;
        ultimoId = id; ultimoNombre = nombre; datos = null; tabActual = 'resumen';
        subtit.textContent = nombre;
        mostrarCargando();

        fetch('index.php?controller=medico&action=historialPaciente&paciente_id=' + encodeURIComponent(id), {
            credentials: 'same-origin', headers: { 'Accept': 'application/json' }, signal: controlador ? controlador.signal : undefined
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false, error: 'Respuesta inesperada del servidor.' }; })
                    .then(function (j) { return { status: r.status, json: j }; });
        }).then(function (x) {
            if (!x.json || !x.json.ok) {
                var reint = x.status >= 500;
                mostrarError((x.json && x.json.error) || 'No se pudo cargar el historial.', reint);
                if (x.status === 401) setTimeout(function () { window.location.href = 'index.php?controller=auth&action=login'; }, 2500);
                return;
            }
            datos = x.json;
            subtit.textContent = datos.paciente.nombre + ' · CI ' + datos.paciente.ci;
            ['consultas', 'tratamientos', 'medicamentos', 'observaciones'].forEach(function (k) {
                var b = modalEl.querySelector('[data-hp-count="' + k + '"]');
                if (b) b.textContent = datos[k].length;
            });
            tabsWrap.hidden = false;
            pintar();
        }).catch(function (e) {
            if (e && e.name === 'AbortError') return;
            mostrarError('No se pudo conectar con el servidor. Revisa tu conexión e inténtalo de nuevo.', true);
        });
    }

    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.btn-hist-paciente');
        if (!btn) return;
        cargar(btn.getAttribute('data-paciente-id'), btn.getAttribute('data-paciente-nombre') || '');
        modal.show();
    });
    modalEl.addEventListener('hidden.bs.modal', function () {
        if (controlador) controlador.abort();
        datos = null; cuerpo.textContent = ''; tabsWrap.hidden = true;
    });
})();
