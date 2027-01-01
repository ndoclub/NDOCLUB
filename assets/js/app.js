/* No Days Off Club - comportamentos leves (o sistema funciona mesmo sem JavaScript) */
(function () {
    'use strict';
    var meta = document.querySelector('meta[name="base-path"]');
    var base = meta ? meta.getAttribute('content') : '';

    // PWA: service worker (só funciona em HTTPS ou localhost)
    var secure = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
    if ('serviceWorker' in navigator && secure) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(function () {});
        });
    }

    function toast(text, bad) {
        var el = document.createElement('div');
        el.className = 'flash ' + (bad ? 'flash-err' : 'flash-ok');
        el.setAttribute('role', 'status');
        el.style.position = 'fixed';
        el.style.top = '12px';
        el.style.left = '16px';
        el.style.right = '16px';
        el.style.zIndex = '60';
        el.style.maxWidth = '528px';
        el.style.margin = '0 auto';
        el.textContent = text;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, bad ? 4200 : 2200);
    }

    // Avisos: fechar no X e sumir sozinho
    document.querySelectorAll('.flash').forEach(function (el) {
        var close = el.querySelector('[data-dismiss]');
        if (close) { close.addEventListener('click', function () { el.remove(); }); }
        if (el.classList.contains('flash-ok')) { setTimeout(function () { el.remove(); }, 7000); }
    });

    document.addEventListener('submit', function (ev) {
        var f = ev.target;
        if (!f || !f.getAttribute) { return; }

        // Confirmação antes de ações sem volta
        var msg = f.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }

        // Curtir sem recarregar a página
        if (f.hasAttribute('data-like') && window.fetch) {
            ev.preventDefault();
            fetch(f.action, {
                method: 'POST',
                body: new FormData(f),
                headers: { 'X-Requested-With': 'fetch' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d || !d.ok) { f.submit(); return; }
                var btn = f.querySelector('.act');
                btn.classList.toggle('on', d.liked);
                btn.setAttribute('aria-pressed', d.liked ? 'true' : 'false');
                btn.querySelector('[data-count]').textContent = d.count;
                if (d.earned > 0) { toast('+' + d.earned + (d.earned === 1 ? ' ponto' : ' pontos')); }
            }).catch(function () { f.submit(); });
        }
    });

    // Enviar o formulário ao trocar um seletor (ex.: mês do ranking)
    document.addEventListener('change', function (ev) {
        var t = ev.target;
        if (t && t.hasAttribute && t.hasAttribute('data-autosubmit') && t.form) { t.form.submit(); }
    });

    // Lista de pacientes: marcar todos / contar os marcados (para atribuir responsável em lote)
    function countChecked() {
        var n = document.querySelectorAll('input[data-check-item]:checked').length;
        var out = document.querySelector('[data-check-count]');
        if (out) { out.textContent = n; }
    }
    document.addEventListener('change', function (ev) {
        var t = ev.target;
        if (!t || !t.hasAttribute) { return; }
        if (t.hasAttribute('data-check-all')) {
            var items = document.querySelectorAll('input[data-check-item]');
            for (var i = 0; i < items.length; i++) { items[i].checked = t.checked; }
            countChecked();
        } else if (t.hasAttribute('data-check-item')) {
            var all = document.querySelector('input[data-check-all]');
            if (all) { all.checked = document.querySelectorAll('input[data-check-item]:not(:checked)').length === 0; }
            countChecked();
        }
    });

    // Menus de "mais opções" (lista de pacientes, usuário no alto): fecham ao clicar fora ou apertar Esc
    function closeMenus(except) {
        var open = document.querySelectorAll('details.ra-menu[open], details.user-menu[open]');
        for (var i = 0; i < open.length; i++) { if (open[i] !== except) { open[i].removeAttribute('open'); } }
    }
    document.addEventListener('click', function (ev) {
        var inside = ev.target.closest ? ev.target.closest('details.ra-menu, details.user-menu') : null;
        closeMenus(inside);
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { closeMenus(null); }
    });

    // Botão "Filtros" da lista de pacientes: abre e fecha o quadro dos filtros
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('[data-toggle-panel]') : null;
        if (!b) { return; }
        var p = document.getElementById(b.getAttribute('data-toggle-panel'));
        if (!p) { return; }
        var wasHidden = p.hasAttribute('hidden');
        if (wasHidden) { p.removeAttribute('hidden'); } else { p.setAttribute('hidden', ''); }
        b.setAttribute('aria-expanded', wasHidden ? 'true' : 'false');
    });

    // Confirmação em botões que escolhem a ação (ex.: Recusar resgate)
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('[data-confirm-click]') : null;
        if (b && !window.confirm(b.getAttribute('data-confirm-click'))) { ev.preventDefault(); }
    });

    // Escolher o plano: preenche a data de vencimento (cadastro) e mostra o valor do plano no campo "valor combinado"
    document.addEventListener('change', function (ev) {
        var sel = ev.target;
        if (!sel || !sel.hasAttribute || !sel.hasAttribute('data-plan-select')) { return; }
        var opt = sel.options[sel.selectedIndex];
        var days = parseInt(opt.getAttribute('data-days'), 10);
        var dateSel = sel.getAttribute('data-date-target');
        if (dateSel && days) {
            var input = document.querySelector(dateSel);
            if (input) {
                var d = new Date();
                d.setDate(d.getDate() + days);
                var mm = ('0' + (d.getMonth() + 1)).slice(-2), dd = ('0' + d.getDate()).slice(-2);
                input.value = d.getFullYear() + '-' + mm + '-' + dd;
            }
        }
        var fillSel = sel.getAttribute('data-price-fill');
        if (fillSel) {
            var amount = document.querySelector(fillSel);
            if (amount && !amount.getAttribute('data-touched')) {
                var pv = opt.getAttribute('data-price');
                amount.value = pv ? pv : '';
            }
        }
        // Atualização 25: "Consultas contratadas" acompanha o padrão do plano, enquanto a pessoa não digitar
        var form = sel.form;
        var consField = form ? form.querySelector('[data-consults-field]') : null;
        if (consField && !consField.getAttribute('data-touched')) {
            consField.value = opt.getAttribute('data-consults') || '';
        }
        var priceSel = sel.getAttribute('data-price-target');
        if (priceSel) {
            var price = document.querySelector(priceSel);
            if (price) {
                var p = opt.getAttribute('data-price');
                price.placeholder = p ? p : 'Igual ao plano';
            }
        }
    });

    // Mostrar/esconder campos conforme uma caixa de marcar (ex.: "É atleta" abre o perfil esportivo)
    document.addEventListener('change', function (ev) {
        var box = ev.target;
        if (!box || !box.hasAttribute || !box.hasAttribute('data-reveal')) { return; }
        var target = document.querySelector(box.getAttribute('data-reveal'));
        if (target) { target.hidden = !box.checked; }
    });

    // Financeiro: formulário de pagamento (cadastro / renovar / registrar)
    //  - cartão em R$ (cai sozinho): mostra bandeira e taxa; esconde "já recebida"
    //  - sem forma escolhida ("só cadastrar"): esconde parcelas, datas e taxas
    //  - forma "cartão": 1ª parcela daqui a 30 dias; outras formas: hoje e "1ª já recebida" marcada
    //  - taxa: preenchida pela tabela de taxas (bandeira x parcelas), a não ser que a pessoa já tenha digitado
    //  - moeda estrangeira com parcela recebida: pede quanto caiu em reais
    function isoDate(d) {
        var mm = ('0' + (d.getMonth() + 1)).slice(-2), dd = ('0' + d.getDate()).slice(-2);
        return d.getFullYear() + '-' + mm + '-' + dd;
    }
    function setHidden(list, hide) {
        for (var i = 0; i < list.length; i++) { list[i].hidden = hide; }
    }
    function syncFee(form) {
        var raw = form.getAttribute('data-fees');
        var brand = form.querySelector('[data-pay-brand]');
        var n = form.querySelector('[data-pay-n]');
        var fee = form.querySelector('[data-pay-fee]');
        if (!raw || !brand || !n || !fee || fee.getAttribute('data-touched')) { return; }
        var map = {};
        try { map = JSON.parse(raw) || {}; } catch (e) { map = {}; }
        var count = parseInt(n.value, 10) || 1;
        var band = count <= 1 ? 1 : (count <= 6 ? 2 : 3);
        var v = map[brand.value] ? map[brand.value][band] : undefined;
        fee.value = (v === undefined || v === null) ? '' : String(v).replace('.', ',');
    }
    function syncPay(form) {
        var m = form.querySelector('[data-pay-method]');
        var cur = form.querySelector('[data-pay-currency]');
        var method = m ? m.value : '';
        var currency = cur ? cur.value : 'BRL';
        var auto = method === 'cartao' && currency === 'BRL';
        var none = method === '' || method === 'none';
        setHidden(form.querySelectorAll('[data-pay-details]'), none);
        setHidden(form.querySelectorAll('[data-auto-only]'), !auto);
        setHidden(form.querySelectorAll('[data-auto-hide]'), auto);
        var box = form.querySelector('[data-pay-paid]');
        var cnt = form.querySelector('[data-pay-paidcount]');
        var field = form.querySelector('[data-brl-field]');
        if (field) {
            var paid = box ? box.checked : (cnt ? parseInt(cnt.value, 10) > 0 : false);
            field.hidden = !(currency !== 'BRL' && !auto && !none && paid);
        }
        syncFee(form);
    }
    document.addEventListener('input', function (ev) {
        var t = ev.target;
        if (t && t.hasAttribute && (t.hasAttribute('data-pay-due') || t.hasAttribute('data-pay-fee') || t.hasAttribute('data-pay-amount') || t.hasAttribute('data-consults-field'))) {
            t.setAttribute('data-touched', '1');
        }
    });
    document.addEventListener('change', function (ev) {
        var t = ev.target;
        if (!t || !t.closest) { return; }
        var form = t.closest('[data-pay-form]');
        if (!form) { return; }
        if (t.hasAttribute('data-pay-method')) {
            var card = t.value === 'cartao';
            var due = form.querySelector('[data-pay-due]');
            if (due && !due.getAttribute('data-touched')) {
                var d = new Date();
                if (card) { d.setDate(d.getDate() + 30); }
                due.value = isoDate(d);
            }
            var box = form.querySelector('[data-pay-paid]');
            if (box) { box.checked = !card; }
        }
        syncPay(form);
    });
    document.addEventListener('DOMContentLoaded', function () {
        var forms = document.querySelectorAll('[data-pay-form]');
        for (var i = 0; i < forms.length; i++) { syncPay(forms[i]); }
    });

    // Botão de clipe (comprovante): fica verde quando há arquivo escolhido
    document.addEventListener('change', function (ev) {
        var t = ev.target;
        if (!t || !t.hasAttribute || !t.hasAttribute('data-file-btn')) { return; }
        var label = t.closest('label');
        if (label) { label.classList.toggle('has-file', !!(t.files && t.files.length)); }
    });

    // Contas a pagar: "Por quantos meses?" só aparece quando "Repete todo mês" está marcado (sem JavaScript, o campo fica sempre visível)
    function initBillRepeat() {
        var chk = document.getElementById('repeat');
        var box = document.getElementById('months-field');
        if (!chk || !box) { return; }
        var sync = function () { box.hidden = !chk.checked; };
        chk.addEventListener('change', sync);
        sync();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initBillRepeat); } else { initBillRepeat(); }

    // Copiar texto (mensagem de boas-vindas)
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('[data-copy]') : null;
        if (!b) { return; }
        var target = document.querySelector(b.getAttribute('data-copy'));
        if (target && navigator.clipboard) {
            navigator.clipboard.writeText(target.innerText || target.textContent).then(function () {
                b.textContent = 'Copiado';
            });
        }
    });

    // Funil do CRM (Kanban): arrastar o cartão para outra coluna muda a etapa do lead (o mesmo que "Mover para…" no cartão).
    // Ganhou e Perdeu (Atualização 16) são as duas últimas colunas do Funil, só de consulta: soltar o cartão numa delas abre o fluxo próprio
    // (converter em paciente / marcar como Perdeu). Em Proposta enviada/Negociação o cartão mostra "Cobranças: N de M" e o número volta do servidor.
    // O cartão só muda de coluna depois que o servidor confirma. Sem JavaScript ficam o seletor "Mover para…" e o botão "Mover".
    // O Follow-up (09.4) usa o mesmo quadro, com colunas por PRAZO (data-follow): só "Hoje" e "Amanhã" aceitam soltar (data-drop = dias a partir de hoje),
    // e o seletor "Reagendar para…" do cartão faz o mesmo para as outras datas. Reagendar só troca a data do retorno.
    function initBoard() {
        var board = document.querySelector('[data-board]');
        if (!board || !window.fetch) { return; }
        board.classList.add('is-js');
        var csrf = board.getAttribute('data-csrf') || '';
        var follow = board.hasAttribute('data-follow');
        var lostBoard = board.hasAttribute('data-lostboard'); // quadro Perdidos (Atualização 18)
        var dragged = null;
        var busy = false;
        var pending = null; // cartão que está esperando a janelinha (motivo da perda ou contato)

        function columns() { return Array.prototype.slice.call(board.querySelectorAll('.kcol')); }
        // colunas por etapa (sem as finais Ganhou e Perdeu): são as que entram no seletor "Mover para…"
        function openColumns() { return columns().filter(function (c) { return !c.hasAttribute('data-final-to'); }); }
        function clearOver() {
            Array.prototype.forEach.call(document.querySelectorAll('.is-over'), function (el) { el.classList.remove('is-over'); });
        }
        function zoneOf(ev) {
            return ev.target && ev.target.closest ? ev.target.closest('.kcol') : null;
        }
        // Onde o cartão vai cair. Se soltou na folga entre duas colunas (ou na borda do quadro), vale a coluna mais próxima:
        // ninguém precisa acertar o pixel.
        function zoneAt(ev) {
            var z = zoneOf(ev);
            if (z) { return z; }
            var r = board.getBoundingClientRect();
            if (ev.clientX < r.left || ev.clientX > r.right || ev.clientY < r.top || ev.clientY > r.bottom) { return null; }
            var best = null, bestD = 21;
            columns().forEach(function (c) {
                var cr = c.getBoundingClientRect();
                var d = ev.clientX < cr.left ? cr.left - ev.clientX : (ev.clientX > cr.right ? ev.clientX - cr.right : 0);
                if (d < bestD) { bestD = d; best = c; }
            });
            return best;
        }
        // Se as colunas não cabem na tela, arrastar perto da borda do quadro rola para o lado sozinho.
        function autoScroll(ev) {
            if (board.scrollWidth <= board.clientWidth + 2) { return; }
            var r = board.getBoundingClientRect();
            if (ev.clientY < r.top - 40 || ev.clientY > r.bottom + 40) { return; }
            if (ev.clientX < r.left + 70) { board.scrollLeft -= 24; } else if (ev.clientX > r.right - 70) { board.scrollLeft += 24; }
        }
        // Setas ‹ › (só aparecem quando as colunas não cabem): rolam o quadro sem precisar arrastar a barra.
        var nav = document.querySelector('[data-board-nav]');
        function navState() {
            if (!nav) { return; }
            var over = board.scrollWidth > board.clientWidth + 4;
            nav.hidden = !over;
            if (!over) { return; }
            var prev = nav.querySelector('[data-board-go="-1"]');
            var next = nav.querySelector('[data-board-go="1"]');
            if (prev) { prev.disabled = board.scrollLeft <= 2; }
            if (next) { next.disabled = board.scrollLeft >= board.scrollWidth - board.clientWidth - 2; }
        }
        if (nav) {
            nav.addEventListener('click', function (ev) {
                var b = ev.target && ev.target.closest ? ev.target.closest('[data-board-go]') : null;
                if (!b) { return; }
                var first = board.querySelector('.kcol');
                var w = first ? first.getBoundingClientRect().width + 12 : 260;
                var dx = parseInt(b.getAttribute('data-board-go'), 10) * Math.max(w, board.clientWidth - w);
                var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (board.scrollBy) { board.scrollBy({ left: dx, behavior: calm ? 'auto' : 'smooth' }); } else { board.scrollLeft += dx; }
            });
            board.addEventListener('scroll', navState, { passive: true });
            window.addEventListener('resize', navState);
            window.addEventListener('load', navState);
            navState();
        }
        function setCount(col, delta) {
            var out = col.querySelector('[data-count]');
            if (out) {
                var n = Math.max(0, (parseInt(out.textContent, 10) || 0) + delta);
                var word = n === 1 ? 'lead' : 'leads';
                out.textContent = n;
                var unit = col.querySelector('[data-unit]');
                if (unit) { unit.textContent = word; }
                var wrap = col.querySelector('[data-count-wrap]');
                if (wrap) { wrap.setAttribute('title', n + ' ' + word + ' ' + (col.getAttribute('data-where') || 'nesta etapa')); }
            }
            var empty = col.querySelector('[data-empty]');
            if (empty) { empty.hidden = col.querySelectorAll('.kcard').length > 0; }
        }
        // contador de cobranças: mostra, atualiza ou tira o chip do cartão conforme a coluna em que ele caiu
        function setChase(card, info) {
            var wrap = card.querySelector('.kc-chase');
            if (!info) { if (wrap && wrap.parentNode) { wrap.parentNode.removeChild(wrap); } return; }
            if (!wrap) {
                wrap = document.createElement('p');
                wrap.className = 'kc-chase';
                card.insertBefore(wrap, card.querySelector('.kc-fu'));
            }
            var chip = wrap.querySelector('.chase');
            if (!chip) { chip = document.createElement('span'); chip.setAttribute('data-chase', ''); wrap.appendChild(chip); }
            chip.className = 'chase' + (info.due ? ' chase-due' : '');
            chip.setAttribute('title', info.hint || 'Quantas vezes você já cobrou o retorno desta proposta.');
            chip.textContent = info.text;
        }
        function rebuildSelect(card, col) {
            var sel = card.querySelector('.kc-move select');
            if (!sel) { return; }
            var grp = sel.querySelector('optgroup');
            for (var i = sel.children.length - 1; i > 0; i--) {
                if (sel.children[i].tagName === 'OPTION') { sel.removeChild(sel.children[i]); }
            }
            openColumns().forEach(function (c) {
                if (c === col || c.getAttribute('data-active') === '0') { return; }
                var o = document.createElement('option');
                o.value = c.getAttribute('data-stage');
                o.textContent = c.getAttribute('data-name');
                sel.insertBefore(o, grp);
            });
            sel.selectedIndex = 0;
        }
        function resetSelect(card) {
            var sel = card.querySelector('.kc-move select');
            if (sel) { sel.selectedIndex = 0; }
        }
        function move(card, to, target) {
            var from = card.closest('.kcol');
            if (busy || !from || (target && target === from)) { resetSelect(card); return; }
            var form = card.querySelector('.kc-move');
            busy = true;
            card.classList.add('is-busy');
            var fd = new FormData();
            fd.append('_csrf', csrf);
            fd.append('stage_id', to);
            fetch(form.action, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    busy = false;
                    card.classList.remove('is-busy');
                    if (!d || !d.ok) { toast((d && d.error) || 'Não foi possível mover o cartão. Atualize a página e tente de novo.', true); resetSelect(card); return; }
                    if (d.redirect) { window.location.href = d.redirect; return; }
                    if (!target) { window.location.reload(); return; }
                    var body = target.querySelector('.kcol-body');
                    var first = body.querySelector('.kcard');
                    body.insertBefore(card, first || body.querySelector('[data-empty]'));
                    setChase(card, target.hasAttribute('data-chase-col') ? d.chase : null);
                    setCount(from, -1);
                    setCount(target, 1);
                    rebuildSelect(card, target);
                    toast(d.message || 'Etapa atualizada.');
                })
                .catch(function () { window.location.reload(); });
        }

        // Follow-up: troca a data do retorno. Sem alvo (seletor do cartão), o servidor diz em que faixa o cartão passa a ficar.
        function reschedule(card, days, target) {
            var from = card.closest('.kcol');
            if (busy || !from || (target && target === from)) { resetSelect(card); return; }
            var form = card.querySelector('.kc-move');
            busy = true;
            card.classList.add('is-busy');
            var fd = new FormData();
            fd.append('_csrf', csrf);
            fd.append('days', days);
            fetch(form.action, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    busy = false;
                    card.classList.remove('is-busy');
                    if (!d || !d.ok) { toast((d && d.error) || 'Não foi possível reagendar. Atualize a página e tente de novo.', true); resetSelect(card); return; }
                    var dest = columns().filter(function (c) { return c.getAttribute('data-bucket') === d.bucket; })[0];
                    if (!dest) { window.location.reload(); return; }
                    var fu = card.querySelector('.kc-fu .fu');
                    if (fu) { fu.className = 'fu fu-' + d.state; fu.textContent = d.text; }
                    var dt = card.querySelector('[data-fu-date]');
                    if (dt) { dt.textContent = d.date; }
                    if (dest !== from) {
                        var body = dest.querySelector('.kcol-body');
                        body.insertBefore(card, body.querySelector('.kcard') || body.querySelector('[data-empty]'));
                        setCount(from, -1);
                        setCount(dest, 1);
                    }
                    resetSelect(card);
                    toast(d.message || 'Retorno reagendado.');
                })
                .catch(function () { window.location.reload(); });
        }
        // no Follow-up só as colunas com data-drop (Hoje, Amanhã) aceitam o cartão
        function canDrop(z) {
            return !follow || (z.classList.contains('kcol') && z.hasAttribute('data-drop'));
        }

        // ---- Janelinhas (Atualização 18): motivo da perda no Funil e contato no quadro Perdidos ----
        function dlgOk(d) { return !!d && typeof d.showModal === 'function'; }
        function wireDialog(dlg) {
            var form = dlg.querySelector('form');
            var err = dlg.querySelector('[data-dlg-error]');
            var btn = form.querySelector('button[type="submit"]');
            function fail(msg) {
                busy = false;
                if (btn) { btn.disabled = false; }
                if (err) { err.textContent = msg; err.hidden = false; }
            }
            dlg.addEventListener('click', function (ev) {
                // fundo escuro ou botão Cancelar fecham (o padding fica no formulário, então clicar dentro da janelinha não fecha)
                if (ev.target === dlg || (ev.target.closest && ev.target.closest('[data-dlg-close]'))) { dlg.close(); }
            });
            dlg.addEventListener('close', function () {
                if (pending) { resetSelect(pending); }
                pending = null;
            });
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                if (busy) { return; }
                busy = true;
                if (btn) { btn.disabled = true; }
                if (err) { err.hidden = true; }
                fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d && d.ok) { window.location.reload(); return; } // o aviso vem da própria página (flash)
                        fail((d && d.error) || 'Não foi possível salvar. Atualize a página e tente de novo.');
                    })
                    .catch(function () { fail('Sem conexão com o servidor. Tente de novo.'); });
            });
        }
        function openDlg(dlg, card, action, hint) {
            var form = dlg.querySelector('form');
            form.reset();
            form.action = action;
            Array.prototype.forEach.call(dlg.querySelectorAll('[data-dlg-name]'), function (el) { el.textContent = card.getAttribute('data-name') || ''; });
            var h = dlg.querySelector('[data-dlg-hint]');
            if (h) { h.textContent = hint || ''; }
            var err = dlg.querySelector('[data-dlg-error]');
            if (err) { err.hidden = true; }
            var btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = false; }
            pending = card;
            dlg.showModal();
            var first = form.querySelector('select, input[type="radio"], textarea');
            if (first) { first.focus(); }
        }
        var lostDlg = document.getElementById('lost-dialog');
        var attDlg = document.getElementById('attempt-dialog');
        if (dlgOk(lostDlg)) { wireDialog(lostDlg); }
        if (dlgOk(attDlg)) { wireDialog(attDlg); }
        // Funil: soltar em Perdeu (ou "Mover para… Perdeu") abre só o motivo; sem suporte à janelinha, cai na ficha como antes
        function askLost(card) {
            if (!dlgOk(lostDlg) || !card.getAttribute('data-lose')) { return false; }
            openDlg(lostDlg, card, card.getAttribute('data-lose'), '');
            return true;
        }
        // Perdidos: o cartão só anda registrando o contato; soltar na coluna seguinte (ou na Base, se for o último) abre a janelinha
        function nextCol(card) {
            var cols = columns();
            var i = cols.indexOf(card.closest('.kcol'));
            return i >= 0 ? (cols[i + 1] || null) : null;
        }
        function askAttempt(card) {
            if (!dlgOk(attDlg) || !card.getAttribute('data-attempt')) { return false; }
            openDlg(attDlg, card, card.getAttribute('data-attempt'), card.getAttribute('data-hint') || '');
            return true;
        }
        if (lostBoard) {
            board.addEventListener('click', function (ev) {
                var a = ev.target && ev.target.closest ? ev.target.closest('[data-attempt-open]') : null;
                if (!a) { return; }
                var card = a.closest('.kcard');
                if (card && askAttempt(card)) { ev.preventDefault(); }
            });
        }

        board.addEventListener('dragstart', function (ev) {
            var card = ev.target && ev.target.closest ? ev.target.closest('.kcard') : null;
            if (!card) { return; }
            // cartões das colunas Ganhou e Perdeu só consultam: não se arrastam
            if (card.classList.contains('kcard-final')) { ev.preventDefault(); return; }
            dragged = card;
            card.classList.add('is-dragging');
            board.classList.add('is-dragging-board');
            ev.dataTransfer.effectAllowed = 'move';
            try { ev.dataTransfer.setData('text/plain', card.getAttribute('data-lead') || ''); } catch (e) {}
        });
        document.addEventListener('dragend', function () {
            if (dragged) { dragged.classList.remove('is-dragging'); }
            board.classList.remove('is-dragging-board');
            dragged = null;
            clearOver();
        });
        document.addEventListener('dragover', function (ev) {
            if (!dragged) { return; }
            autoScroll(ev);
            var z = zoneAt(ev);
            if (!z || !canDrop(z)) { clearOver(); return; }
            ev.preventDefault();
            ev.dataTransfer.dropEffect = 'move';
            if (lostBoard && z !== nextCol(dragged)) { clearOver(); return; } // só a coluna seguinte acende; as outras explicam ao soltar
            if (!z.classList.contains('is-over')) { clearOver(); z.classList.add('is-over'); }
        });
        document.addEventListener('drop', function (ev) {
            if (!dragged) { return; }
            var z = zoneAt(ev);
            if (!z || !canDrop(z)) { return; }
            ev.preventDefault();
            var card = dragged;
            clearOver();
            if (follow) { reschedule(card, z.getAttribute('data-drop'), z); return; }
            if (lostBoard) {
                if (z === card.closest('.kcol')) { return; }
                if (z === nextCol(card)) { askAttempt(card); } else { toast('Para mudar o cartão de coluna, registre o contato: ele passa sozinho para o prazo seguinte.', true); }
                return;
            }
            if (z.getAttribute('data-final-to') === 'lost' && askLost(card)) { return; }
            if (z.hasAttribute('data-final-to')) { move(card, z.getAttribute('data-final-to'), null); } else { move(card, z.getAttribute('data-stage'), z); }
        });
        // "Mover para…" no cartão (celular, teclado): mesma ação do arrastar
        board.addEventListener('change', function (ev) {
            var sel = ev.target;
            if (!sel || !sel.closest || !sel.closest('.kc-move') || !sel.value) { return; }
            var card = sel.closest('.kcard');
            if (follow) {
                // "Outra data…": a ficha do lead tem o campo de data
                if (sel.value === 'date') { window.location.href = sel.closest('.kc-move').getAttribute('data-ficha') || '#'; return; }
                reschedule(card, sel.value, null);
                return;
            }
            if (sel.value === 'lost' && askLost(card)) { return; }
            var col = openColumns().filter(function (c) { return c.getAttribute('data-stage') === sel.value; })[0] || null;
            move(card, sel.value, col);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initBoard); } else { initBoard(); }

    // Abas pequenas (Visão executiva > Distribuição da carteira: Plano | Sexo | Modalidade).
    // Sem JavaScript os painéis aparecem todos, um embaixo do outro.
    function initSegTabs() {
        var boxes = document.querySelectorAll('[data-segtabs]');
        Array.prototype.forEach.call(boxes, function (box) {
            var bar = box.querySelector('[role="tablist"]');
            var tabs = box.querySelectorAll('[data-seg]');
            var panels = box.querySelectorAll('[data-seg-panel]');
            if (!bar || !tabs.length) { return; }
            function show(name, focus) {
                Array.prototype.forEach.call(tabs, function (t) {
                    var on = t.getAttribute('data-seg') === name;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.tabIndex = on ? 0 : -1;
                    if (on && focus) { t.focus(); }
                });
                Array.prototype.forEach.call(panels, function (p) {
                    p.hidden = p.getAttribute('data-seg-panel') !== name;
                });
            }
            box.classList.add('is-js');
            bar.hidden = false;
            show(tabs[0].getAttribute('data-seg'), false);
            Array.prototype.forEach.call(tabs, function (t, i) {
                t.addEventListener('click', function () { show(t.getAttribute('data-seg'), false); });
                t.addEventListener('keydown', function (ev) {
                    var j = ev.key === 'ArrowRight' ? i + 1 : (ev.key === 'ArrowLeft' ? i - 1 : -1);
                    if (j < 0 || j >= tabs.length) { return; }
                    ev.preventDefault();
                    show(tabs[j].getAttribute('data-seg'), true);
                });
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initSegTabs); } else { initSegTabs(); }

    // Atualização 19: o "?" de ajuda (help_tip). Um clique abre a explicação, outro clique fora (ou Esc) fecha.
    function closeHelps(except) {
        Array.prototype.forEach.call(document.querySelectorAll('.help-tip:not([hidden])'), function (tip) {
            if (tip === except) { return; }
            tip.hidden = true;
            var b = tip.parentNode.querySelector('[data-help]');
            if (b) { b.setAttribute('aria-expanded', 'false'); }
        });
    }
    document.addEventListener('click', function (ev) {
        var t = ev.target;
        var btn = t.closest ? t.closest('[data-help]') : null;
        if (!btn) {
            if (!(t.closest && t.closest('.help-tip'))) { closeHelps(null); }
            return;
        }
        ev.preventDefault();
        var tip = btn.parentNode.querySelector('.help-tip');
        if (!tip) { return; }
        var opening = tip.hidden;
        closeHelps(opening ? tip : null);
        tip.hidden = !opening;
        btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (opening) {
            // mantém a caixa inteira dentro da tela (só CSSOM: a política de segurança não aceita style no HTML)
            tip.style.left = '0px';
            var r = tip.getBoundingClientRect();
            var shift = 0;
            if (r.right > window.innerWidth - 8) { shift = window.innerWidth - 8 - r.right; }
            if (r.left + shift < 8) { shift = 8 - r.left; }
            tip.style.left = shift + 'px';
        }
    });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { closeHelps(null); } });
    // Atualização 24 - Registrar contato numa etapa com cobranças (Proposta enviada/Negociação): o Resultado escolhido mostra o que acontece
    // com a conta de cobranças, sugere os dias do próximo retorno e avisa quando a data do retorno é obrigatória.
    (function () {
        var form = document.querySelector('form[data-chase-plan]');
        if (!form) { return; }
        var plan = {};
        try { plan = JSON.parse(form.getAttribute('data-chase-plan') || '{}'); } catch (e) { return; }
        var res = form.querySelector('[name="result"]');
        var days = form.querySelector('[name="next_days"]');
        var hint = form.querySelector('[data-chase-hint]');
        var legend = form.querySelector('[data-next-legend]');
        var stage = form.querySelector('[name="stage_id"]');
        var cur = form.getAttribute('data-stage-current');
        if (!res) { return; }
        var touched = false;
        if (days) { days.addEventListener('input', function () { touched = true; }); }
        function stays() { return !stage || stage.value === cur; }
        function apply() {
            var stay = stays();
            res.required = stay;
            var p = plan[res.value];
            if (!stay || !p) {
                if (hint) { hint.textContent = stay ? '' : 'Com a mudança de etapa a conta de cobranças volta a zero.'; }
                if (legend) { legend.textContent = 'Próximo retorno'; }
                return;
            }
            if (hint) { hint.textContent = p.hint; }
            if (legend) { legend.textContent = p.need ? 'Próximo retorno (obrigatório)' : 'Próximo retorno'; }
            if (days && !touched) { days.value = p.days === null || p.days === undefined ? '' : String(p.days); }
        }
        res.addEventListener('change', apply);
        if (stage) { stage.addEventListener('change', apply); }
        apply();
    })();
})();


// Atualização 25: botão "Mais…" do celular (mostra/esconde o que tem a classe m-sec dentro de .m-more-wrap)
(function () {
    document.addEventListener('click', function (ev) {
        var b = ev.target && ev.target.closest ? ev.target.closest('[data-m-toggle]') : null;
        if (!b) { return; }
        var wrap = b.closest('.m-more-wrap, .m-more-wrap2');
        if (!wrap) { return; }
        var open = wrap.classList.toggle('is-open');
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
        b.textContent = open ? (b.getAttribute('data-open') || 'Menos') : (b.getAttribute('data-closed') || 'Mais');
    });
})();
