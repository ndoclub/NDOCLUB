/* No Days Off Club - aparência (claro / escuro / automático)
   Roda no <head>, antes de a tela aparecer, para não piscar claro e depois escuro.
   Só o app do paciente e as telas de entrada usam (o painel da equipe continua claro).
   A escolha fica neste aparelho (localStorage). "auto" acompanha o celular. */
(function () {
    'use strict';
    var KEY = 'ndo_theme';
    var root = document.documentElement;
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function saved() {
        try {
            var v = window.localStorage.getItem(KEY);
            return v === 'light' || v === 'dark' ? v : 'auto';
        } catch (e) { return 'auto'; }
    }

    function apply(pref) {
        var dark = pref === 'dark' || (pref === 'auto' && !!(mq && mq.matches));
        root.setAttribute('data-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-theme-pref', pref);
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) { meta.setAttribute('content', dark ? '#141210' : '#F5F3EE'); }
        var btns = document.querySelectorAll('[data-theme-set]');
        for (var i = 0; i < btns.length; i++) {
            btns[i].setAttribute('aria-pressed', btns[i].getAttribute('data-theme-set') === pref ? 'true' : 'false');
        }
    }

    function set(pref) {
        try { window.localStorage.setItem(KEY, pref); } catch (e) { /* sem armazenamento: vale só nesta tela */ }
        apply(pref);
    }

    apply(saved());
    window.ndoTheme = { get: saved, set: set };

    if (mq) {
        var onChange = function () { if (saved() === 'auto') { apply('auto'); } };
        if (mq.addEventListener) { mq.addEventListener('change', onChange); } else if (mq.addListener) { mq.addListener(onChange); }
    }
    document.addEventListener('DOMContentLoaded', function () { apply(saved()); });
    document.addEventListener('click', function (ev) {
        var t = ev.target && ev.target.closest ? ev.target.closest('[data-theme-set]') : null;
        if (t) { set(t.getAttribute('data-theme-set')); }
    });
}());
