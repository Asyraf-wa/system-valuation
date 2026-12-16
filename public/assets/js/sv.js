/*
  system-valuation page behaviour (vanilla, no build). Works with app.js from CTP-Theme.
  - data-toggle-group / data-show-for: show the section for the chosen radio
  - data-save-estimate, data-saved-list: estimates kept in this browser (localStorage)
  - data-download: download a JSON document embedded in the page
  Text comes from the page (data-* attributes), so it is already translated.
*/
(function () {
    'use strict';

    // ---- Show the section that matches the chosen radio ----
    function syncGroup(group) {
        var chosen = document.querySelector('input[data-toggle-group="' + group + '"]:checked');
        var value = chosen ? chosen.value : '';
        document.querySelectorAll('[data-show-for^="' + group + '="]').forEach(function (el) {
            var values = el.getAttribute('data-show-for').split('=')[1].split(',');
            el.hidden = values.indexOf(value) === -1;
        });
    }
    var groups = {};
    document.querySelectorAll('input[data-toggle-group]').forEach(function (input) {
        groups[input.dataset.toggleGroup] = true;
        input.addEventListener('change', function () { syncGroup(input.dataset.toggleGroup); });
    });
    Object.keys(groups).forEach(syncGroup);

    // ---- Print or save as PDF (report) ----
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // Paper is always light: switch the theme while printing, then put it back.
    var themeBeforePrint = null;
    window.addEventListener('beforeprint', function () {
        themeBeforePrint = document.documentElement.getAttribute('data-theme');
        document.documentElement.setAttribute('data-theme', 'light');
    });
    window.addEventListener('afterprint', function () {
        if (themeBeforePrint !== null) document.documentElement.setAttribute('data-theme', themeBeforePrint);
        themeBeforePrint = null;
    });

    // ---- Download an embedded JSON document ----
    document.querySelectorAll('[data-download]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var src = document.getElementById(btn.dataset.download);
            if (!src) return;
            var blob = new Blob([JSON.stringify(JSON.parse(src.textContent), null, 2) + '\n'], { type: 'application/json' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = btn.dataset.filename || 'estimate.json';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
        });
    });

    // ---- Estimates saved in this browser ----
    var KEY = 'sv.estimates';
    function load() {
        try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; }
    }
    function store(list) {
        try { localStorage.setItem(KEY, JSON.stringify(list.slice(0, 20))); return true; } catch (e) { return false; }
    }

    document.querySelectorAll('[data-save-estimate]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var src = document.getElementById(btn.dataset.saveEstimate);
            if (!src) return;
            var input = JSON.parse(src.textContent);
            var list = load();
            list.unshift({ name: btn.dataset.name || '', saved: new Date().toISOString(), summary: btn.dataset.summary || '', input: input });
            if (store(list) && window.toast) window.toast(btn.dataset.done, 'success');
        });
    });

    var listEl = document.querySelector('[data-saved-list]');
    if (listEl) {
        var list = load();
        var tpl = document.getElementById('saved-item');
        var form = document.getElementById('open-saved');
        var empty = document.querySelector('[data-saved-empty]');
        if (empty) empty.hidden = list.length > 0;
        list.forEach(function (item, i) {
            var node = tpl.content.firstElementChild.cloneNode(true);
            node.querySelector('[data-f="name"]').textContent = item.name || listEl.dataset.untitled;
            node.querySelector('[data-f="meta"]').textContent = new Date(item.saved).toLocaleString(document.documentElement.lang) + (item.summary ? ' · ' + item.summary : '');
            node.querySelector('[data-open]').addEventListener('click', function () {
                form.querySelector('[name="json"]').value = JSON.stringify(item.input);
                form.submit();
            });
            node.querySelector('[data-remove]').addEventListener('click', function () {
                var all = load();
                all.splice(i, 1);
                store(all);
                node.remove();
                if (empty) empty.hidden = all.length > 0;
            });
            listEl.appendChild(node);
        });
    }

    // ---- Named rows (UCP list mode): add, remove, and count them live ----
    function countRows() {
        var out = document.querySelector('[data-ucp-summary]');
        if (!out) return;
        var n = { actor: { simple: 0, average: 0, complex: 0 }, usecase: { simple: 0, average: 0, complex: 0 } };
        ['actor', 'usecase'].forEach(function (prefix) {
            document.querySelectorAll('[data-rows="' + prefix + '"] [data-row]').forEach(function (row) {
                var name = row.querySelector('input').value.trim();
                var type = row.querySelector('select').value;
                if (name !== '' && n[prefix][type] !== undefined) n[prefix][type]++;
            });
        });
        var values = { people: n.actor.complex, systems: n.actor.simple, other: n.actor.average,
            short: n.usecase.simple, medium: n.usecase.average, long: n.usecase.complex };
        out.textContent = out.dataset.ucpSummary.replace(/:(people|systems|other|short|medium|long)\b/g, function (m, k) { return values[k]; });
    }
    document.querySelectorAll('[data-add-row]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var prefix = btn.dataset.addRow;
            var tpl = document.querySelector('template[data-row-template="' + prefix + '"]');
            var list = document.querySelector('[data-rows="' + prefix + '"]');
            if (!tpl || !list) return;
            list.appendChild(tpl.content.cloneNode(true));
            var rows = list.querySelectorAll('[data-row]');
            rows[rows.length - 1].querySelector('input').focus();
            countRows();
        });
    });
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-remove-row]');
        if (!btn) return;
        var row = btn.closest('[data-row]');
        var list = row.parentElement;
        var addBtn = document.querySelector('[data-add-row="' + list.dataset.rows + '"]');
        row.remove();
        if (addBtn) addBtn.focus();
        countRows();
    });
    document.addEventListener('input', function (ev) { if (ev.target.closest('[data-row]')) countRows(); });
    document.addEventListener('change', function (ev) { if (ev.target.closest('[data-row]')) countRows(); });
    countRows();
})();
