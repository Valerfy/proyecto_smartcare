/* FASE 3-B · Registro semanal: indicador de carga al cambiar de semana y recuerdo de la pestaña activa. */
(function () {
    'use strict';
    var loader = document.getElementById('rsCargando');

    function mostrar() { if (loader) loader.hidden = false; }
    document.querySelectorAll('a.rs-nav:not(.disabled)').forEach(function (a) { a.addEventListener('click', mostrar); });
    document.querySelectorAll('form.rs-nav-form').forEach(function (f) { f.addEventListener('submit', mostrar); });
    // Al volver con «atrás» el navegador puede restaurar la página con el indicador visible
    window.addEventListener('pageshow', function () { if (loader) loader.hidden = true; });

    // Pestaña activa: se conserva al cambiar de semana (solo preferencia de pantalla)
    var KEY = 'rsTabActiva';
    var tabs = document.getElementById('rsTabs');
    if (!tabs) return;
    try {
        var guardada = sessionStorage.getItem(KEY);
        if (guardada) {
            var btn = tabs.querySelector('[data-bs-target="' + guardada + '"]');
            if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
        }
    } catch (e) { /* sessionStorage no disponible: se ignora */ }
    tabs.addEventListener('shown.bs.tab', function (ev) {
        try { sessionStorage.setItem(KEY, ev.target.getAttribute('data-bs-target')); } catch (e) {}
    });
})();
