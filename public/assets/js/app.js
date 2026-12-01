/* ThalesEvents – interactions (aucune dépendance externe, compatible CSP script-src 'self') */
(function () {
  'use strict';
  /* Textes affichés par le script, dans la langue de la page */
  var EN = (document.documentElement.lang || 'fr').toLowerCase().indexOf('en') === 0;
  var T = {
    copied: EN ? 'Copied ✓' : 'Copié ✓',
    linkPrompt: EN ? 'Link address (https://… or mailto:…)' : 'Adresse du lien (https://… ou mailto:…)',
    uploadFailed: EN ? 'The image upload failed.' : "Le téléversement de l'image a échoué.",
    oneDate: EN ? 'An event must have at least one date.' : 'Un évènement doit avoir au moins une date.'
  };
  var csrf = function () {
    var el = document.querySelector('input[name="_csrf"]');
    return el ? el.value : '';
  };

  /* Confirmation des actions destructrices */
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
    var busy = form.getAttribute('data-busy');
    var btn = form.querySelector('button[type=submit]');
    if (btn) {
      if (form.dataset.submitted === '1') { ev.preventDefault(); return; }
      form.dataset.submitted = '1';
      btn.classList.add('is-busy');
      if (busy) { btn.textContent = busy; }
    }
  });

  /* Tri des tableaux sur chaque colonne */
  document.querySelectorAll('table[data-sortable]').forEach(function (table) {
    var heads = table.querySelectorAll('thead th');
    heads.forEach(function (th, idx) {
      var type = th.getAttribute('data-sort');
      if (!type) { return; }
      th.tabIndex = 0;
      var run = function () {
        var asc = th.getAttribute('aria-sort') !== 'ascending';
        heads.forEach(function (h) { h.removeAttribute('aria-sort'); });
        th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
        var tbody = table.tBodies[0];
        var rows = Array.prototype.slice.call(tbody.rows);
        var key = function (row) {
          var cell = row.cells[idx];
          var v = cell.hasAttribute('data-value') ? cell.getAttribute('data-value') : cell.textContent.trim();
          return type === 'num' ? parseFloat(v) || 0 : v.toLocaleLowerCase();
        };
        rows.sort(function (a, b) {
          var x = key(a), y = key(b);
          var r = type === 'num' ? x - y : String(x).localeCompare(String(y), 'fr', { numeric: true });
          return asc ? r : -r;
        });
        rows.forEach(function (r) { tbody.appendChild(r); });
      };
      th.addEventListener('click', run);
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); run(); } });
    });
  });

  /* Lignes cliquables */
  document.querySelectorAll('tr[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (e) {
      if (e.target.closest('a, button, form')) { return; }
      window.location.href = tr.getAttribute('data-href');
    });
  });

  /* Jauges */
  document.querySelectorAll('[data-width]').forEach(function (el) {
    var w = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-width')) || 0));
    requestAnimationFrame(function () { el.style.width = w + '%'; });
  });

  /* Copier l'URL publique */
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentNode.querySelector('[data-copy-source]');
      var done = function () { var t = btn.textContent; btn.textContent = T.copied; setTimeout(function () { btn.textContent = t; }, 1500); };
      if (navigator.clipboard) { navigator.clipboard.writeText(input.value).then(done); }
      else { input.select(); document.execCommand('copy'); done(); }
    });
  });

  /* Éditeur de texte riche */
  document.querySelectorAll('[data-editor]').forEach(function (wrap) {
    var area = wrap.querySelector('.editor__area');
    var source = wrap.querySelector('.editor__source');
    var file = wrap.querySelector('[data-editor-file]');
    area.innerHTML = source.value; // contenu déjà filtré côté serveur
    var sync = function () { source.value = area.innerHTML; };
    area.addEventListener('input', sync);
    var form = wrap.closest('form');
    if (form) { form.addEventListener('submit', sync, true); }
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* ignore */ }

    // Collage en texte brut structuré, pour éviter d'importer des styles parasites
    area.addEventListener('paste', function (e) {
      var html = e.clipboardData && e.clipboardData.getData('text/html');
      if (!html) { return; }
      e.preventDefault();
      var tmp = document.createElement('div');
      tmp.innerHTML = html;
      tmp.querySelectorAll('script,style,meta,link,iframe,object').forEach(function (n) { n.remove(); });
      tmp.querySelectorAll('*').forEach(function (n) {
        for (var i = n.attributes.length - 1; i >= 0; i--) {
          var a = n.attributes[i].name;
          if (['href', 'src', 'alt'].indexOf(a) === -1) { n.removeAttribute(a); }
        }
      });
      document.execCommand('insertHTML', false, tmp.innerHTML);
      sync();
    });

    var savedRange = null;
    var saveSel = function () {
      var s = window.getSelection();
      if (s.rangeCount && area.contains(s.anchorNode)) { savedRange = s.getRangeAt(0).cloneRange(); }
    };
    var restoreSel = function () {
      area.focus();
      if (savedRange) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(savedRange); }
    };
    area.addEventListener('keyup', saveSel);
    area.addEventListener('mouseup', saveSel);

    wrap.querySelectorAll('[data-cmd]').forEach(function (btn) {
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
      btn.addEventListener('click', function () {
        var cmd = btn.getAttribute('data-cmd');
        saveSel();
        if (cmd === 'link') {
          var u = window.prompt(T.linkPrompt, 'https://');
          if (!u || !/^(https?:\/\/|mailto:)/i.test(u)) { return; }
          restoreSel();
          document.execCommand('createLink', false, u);
        } else if (cmd === 'image') {
          file.click();
          return;
        } else {
          area.focus();
          document.execCommand(cmd, false, btn.getAttribute('data-arg') ? '<' + btn.getAttribute('data-arg') + '>' : null);
        }
        sync();
      });
    });

    file.addEventListener('change', function () {
      if (!file.files.length) { return; }
      var fd = new FormData();
      fd.append('image', file.files[0]);
      fd.append('_csrf', csrf());
      fetch(document.body.getAttribute('data-upload-url'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.error) { window.alert(j.error); return; }
          restoreSel();
          document.execCommand('insertImage', false, j.url);
          sync();
        })
        .catch(function () { window.alert(T.uploadFailed); })
        .finally(function () { file.value = ''; });
    });
  });

  /* Formulaire d'évènement : affichage conditionnel, onglets de langue, dates */
  document.querySelectorAll('[data-event-form]').forEach(function (form) {
    var update = function () {
      var type = (form.querySelector('input[name=type]:checked') || {}).value;
      var inv = (form.querySelector('input[name=invitation_type]:checked') || {}).value;
      // Webinar : toujours en distanciel, les formats présentiels sont désactivés
      var formats = form.querySelectorAll('input[name=format]');
      formats.forEach(function (r) {
        if (type === 'webinar') {
          if (!r.disabled && r.checked) { form.dataset.lastFormat = r.value; }
          r.checked = false;
          r.disabled = true;
        } else {
          r.disabled = false;
        }
      });
      if (type !== 'webinar' && !form.querySelector('input[name=format]:checked')) {
        var keep = form.querySelector('input[name=format][value="' + (form.dataset.lastFormat || 'onsite') + '"]');
        if (keep) { keep.checked = true; }
      }
      form.querySelectorAll('[data-webinar-note]').forEach(function (el) { el.hidden = type !== 'webinar'; });
      form.querySelectorAll('[data-show-if-restricted]').forEach(function (el) { el.hidden = inv !== 'restricted'; });
      var cap = form.querySelector('[data-label-seminar]');
      if (cap) { cap.textContent = cap.getAttribute(type === 'webinar' ? 'data-label-webinar' : 'data-label-seminar'); }
      var capInput = form.querySelector('input[name=capacity]');
      if (capInput) { capInput.required = type === 'seminar'; }
    };
    form.addEventListener('change', update);
    update();

    var tabs = form.querySelectorAll('[data-lang-tab]');
    var show = function (lang) {
      tabs.forEach(function (t) { t.classList.toggle('is-active', t.getAttribute('data-lang-tab') === lang); });
      form.querySelectorAll('[data-lang-panel]').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-lang-panel') === lang); });
    };
    tabs.forEach(function (t) {
      t.addEventListener('click', function () { show(t.getAttribute('data-lang-tab')); });
      var panel = form.querySelector('[data-lang-panel=' + t.getAttribute('data-lang-tab') + ']');
      if (panel && panel.querySelector('.has-error')) { t.classList.add('has-error'); }
    });
    // Champ requis masqué dans l'autre onglet : on bascule dessus pour afficher l'erreur
    form.addEventListener('invalid', function (e) {
      var panel = e.target.closest('[data-lang-panel]');
      if (panel && !panel.classList.contains('is-active')) { show(panel.getAttribute('data-lang-panel')); }
    }, true);
    var firstErr = form.querySelector('[data-lang-panel] .has-error');
    if (firstErr) { show(firstErr.closest('[data-lang-panel]').getAttribute('data-lang-panel')); }

    var dates = form.querySelector('[data-dates]');
    var tpl = document.getElementById('date-row-template');
    form.querySelector('[data-add-date]').addEventListener('click', function () {
      var node = tpl.content.cloneNode(true);
      var rows = dates.querySelectorAll('[data-date-row]');
      dates.insertBefore(node, rows.length ? rows[rows.length - 1].nextSibling : dates.firstChild);
    });
    dates.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove-date]');
      if (!b) { return; }
      if (dates.querySelectorAll('[data-date-row]').length <= 1) { window.alert(T.oneDate); return; }
      b.closest('[data-date-row]').remove();
    });
  });

  /* Paramètres du connecteur : n'afficher que le bloc du transport choisi */
  document.querySelectorAll('[data-transport-form]').forEach(function (form) {
    var update = function () {
      var v = (form.querySelector('input[name=transport]:checked') || {}).value;
      form.querySelectorAll('[data-transport]').forEach(function (b) { b.hidden = b.getAttribute('data-transport') !== v; });
    };
    form.addEventListener('change', update);
    update();
  });
})();
