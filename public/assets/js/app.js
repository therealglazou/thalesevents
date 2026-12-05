/* ThalesEvents – interactions (aucune dépendance externe, compatible CSP script-src 'self') */
(function () {
  'use strict';
  /* Textes affichés par le script, dans la langue de la page */
  var EN = (document.documentElement.lang || 'fr').toLowerCase().indexOf('en') === 0;
  var T = {
    copied: EN ? 'Copied ✓' : 'Copié ✓',
    linkPrompt: EN ? 'Link address (https://… or mailto:…)' : 'Adresse du lien (https://… ou mailto:…)',
    uploadFailed: EN ? 'The image upload failed.' : "Le téléversement de l'image a échoué.",
    oneDate: EN ? 'An event must have at least one date.' : 'Un évènement doit avoir au moins une date.',
    requestFailed: EN ? 'The request failed. Reload the page and try again.' : 'La requête a échoué. Rechargez la page et réessayez.',
    loading: EN ? 'Loading…' : 'Chargement…',
    snippetsTitle: EN ? 'Saved texts' : 'Textes sauvegardés',
    snippetSave: EN ? 'Save this text to my account…' : 'Sauvegarder ce texte dans mon compte…',
    snippetImport: EN ? 'Insert at the cursor:' : "Importer au point d'insertion :",
    snippetNone: EN ? 'No saved text yet.' : 'Aucun texte sauvegardé pour le moment.',
    snippetInsert: EN ? 'Insert this text at the cursor' : "Insérer ce texte au point d'insertion",
    snippetDelete: EN ? 'Delete this saved text' : 'Supprimer ce texte sauvegardé',
    snippetDeleteConfirm: EN ? 'Delete the saved text “%s”?' : 'Supprimer le texte sauvegardé « %s » ?',
    snippetEmpty: EN ? 'This text area is empty: there is nothing to save.' : "La zone de texte est vide : il n'y a rien à sauvegarder.",
    snippetName: EN ? 'Name of the saved text (an existing name is replaced):' : 'Nom du texte sauvegardé (un nom existant est remplacé) :',
    close: EN ? 'Close' : 'Fermer',
    cancel: EN ? 'Cancel' : 'Annuler',
    mapTitle: EN ? 'Insert a Google Maps map' : 'Insérer une carte Google Maps',
    mapAddress: EN ? 'Address of the place' : 'Adresse du lieu',
    mapHint: EN ? 'A small map of the place is inserted at the cursor, with a button that opens Google Maps in a new tab.' : "Une petite carte du lieu est insérée au point d'insertion, avec un bouton qui ouvre Google Maps dans un nouvel onglet.",
    mapInsert: EN ? 'Insert the map' : 'Insérer la carte',
    mapLoading: EN ? 'Fetching the map…' : 'Récupération de la carte…',
    sectionDelete: EN ? 'Delete this information tab, in both languages?' : "Supprimer cet onglet d'informations, dans les deux langues ?"
  };
  document.documentElement.classList.add('js');
  var csrf = function () {
    var el = document.querySelector('input[name="_csrf"]');
    return el ? el.value : '';
  };

  /* Confirmation des actions destructrices */
  document.addEventListener('submit', function (ev) {
    if (ev.defaultPrevented) { return; } // envoi déjà bloqué (contrôle du formulaire d'inscription)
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
        // Les lignes de détail (réponses d'un inscrit) suivent leur ligne principale
        var rows = Array.prototype.slice.call(tbody.rows).filter(function (r) { return !r.hasAttribute('data-detail-row'); });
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
        rows.forEach(function (r) {
          var detail = r.nextElementSibling && r.nextElementSibling.hasAttribute('data-detail-row') ? r.nextElementSibling : null;
          tbody.appendChild(r);
          if (detail) { tbody.appendChild(detail); }
        });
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

  /* Éditeur de texte riche — initialisé aussi pour les onglets d'informations ajoutés à la volée */
  var snippetsUrl = document.body.getAttribute('data-snippets-url');
  var postForm = function (url, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    fd.append('_csrf', csrf());
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
      .then(function (r) { return r.json().catch(function () { return { error: T.requestFailed }; }); });
  };
  var getJson = function (url) {
    return fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return { error: T.requestFailed }; }); });
  };
  var openMenu = null;
  var closeMenu = function () {
    if (!openMenu) { return; }
    openMenu.menu.remove();
    openMenu.toggle.setAttribute('aria-expanded', 'false');
    openMenu = null;
  };
  document.addEventListener('mousedown', function (e) {
    if (openMenu && !openMenu.menu.contains(e.target) && e.target !== openMenu.toggle) { closeMenu(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); } });

  var initEditor = function (wrap) {
    if (wrap.dataset.ready === '1') { return; }
    wrap.dataset.ready = '1';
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
      var s = window.getSelection();
      s.removeAllRanges();
      if (savedRange) { s.addRange(savedRange); return; }
      // Aucun point d'insertion mémorisé : fin de la zone
      var r = document.createRange();
      r.selectNodeContents(area);
      r.collapse(false);
      s.addRange(r);
    };
    area.addEventListener('keyup', saveSel);
    area.addEventListener('mouseup', saveSel);
    area.addEventListener('blur', saveSel);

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
        } else if (cmd === 'map') {
          // Langue du texte de la carte : celle de la zone (champ *_en) sinon celle de l'interface
          var mapLang = /_en\]?$/.test(source.name) ? 'en' : (/_fr\]?$/.test(source.name) ? 'fr' : (EN ? 'en' : 'fr'));
          openMapDialog(mapLang, function (html) { restoreSel(); document.execCommand('insertHTML', false, html); sync(); saveSel(); });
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
      uploadImage(file.files[0]).then(function (j) {
        if (!j) { return; }
        restoreSel();
        document.execCommand('insertImage', false, j.url);
        sync();
      }).finally(function () { file.value = ''; });
    });

    /* Menu ⇄ : sauvegarder le texte de la zone dans son compte, ou importer un texte sauvegardé */
    var toggle = wrap.querySelector('[data-snippets-toggle]');
    if (!toggle || !snippetsUrl) { return; }
    toggle.addEventListener('mousedown', function (e) { e.preventDefault(); saveSel(); });
    toggle.addEventListener('click', function () {
      if (openMenu && openMenu.toggle === toggle) { closeMenu(); return; }
      closeMenu();
      var menu = document.createElement('div');
      menu.className = 'snippets';
      menu.setAttribute('role', 'menu');
      var status = document.createElement('p');
      status.className = 'snippets__status';
      status.setAttribute('role', 'status');
      var say = function (msg, isError) { status.textContent = msg || ''; status.classList.toggle('is-error', !!isError); };

      var head = document.createElement('p');
      head.className = 'snippets__head';
      head.textContent = T.snippetsTitle;
      var saveBtn = document.createElement('button');
      saveBtn.type = 'button';
      saveBtn.className = 'snippets__save';
      saveBtn.setAttribute('role', 'menuitem');
      saveBtn.textContent = T.snippetSave;
      var listTitle = document.createElement('p');
      listTitle.className = 'snippets__subhead';
      listTitle.textContent = T.snippetImport;
      var list = document.createElement('ul');
      list.className = 'snippets__list';
      menu.append(head, saveBtn, listTitle, list, status);
      wrap.querySelector('.editor__toolbar').appendChild(menu);
      toggle.setAttribute('aria-expanded', 'true');
      openMenu = { menu: menu, toggle: toggle };

      var render = function () {
        list.innerHTML = '<li class="snippets__empty">' + T.loading + '</li>';
        getJson(snippetsUrl).then(function (j) {
          list.innerHTML = '';
          if (j.error) { say(j.error, true); return; }
          if (!j.snippets.length) {
            var li0 = document.createElement('li');
            li0.className = 'snippets__empty';
            li0.textContent = T.snippetNone;
            list.appendChild(li0);
            return;
          }
          j.snippets.forEach(function (sn) {
            var li = document.createElement('li');
            li.className = 'snippets__item';
            var use = document.createElement('button');
            use.type = 'button';
            use.className = 'snippets__use';
            use.setAttribute('role', 'menuitem');
            use.title = T.snippetInsert;
            var nm = document.createElement('span');
            nm.textContent = sn.name;
            var dt = document.createElement('small');
            dt.textContent = sn.updated;
            use.append(nm, dt);
            use.addEventListener('mousedown', function (e) { e.preventDefault(); });
            use.addEventListener('click', function () {
              getJson(snippetsUrl + '/' + sn.id).then(function (r) {
                if (r.error) { say(r.error, true); return; }
                closeMenu();
                restoreSel();
                document.execCommand('insertHTML', false, r.html);
                sync();
                saveSel();
              });
            });
            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'snippets__delete';
            del.textContent = '✕';
            del.title = T.snippetDelete;
            del.setAttribute('aria-label', T.snippetDelete + ' : ' + sn.name);
            del.addEventListener('click', function () {
              if (!window.confirm(T.snippetDeleteConfirm.replace('%s', sn.name))) { return; }
              postForm(snippetsUrl + '/' + sn.id + '/delete', {}).then(function (r) { say(r.error || r.message, !!r.error); render(); });
            });
            li.append(use, del);
            list.appendChild(li);
          });
        });
      };
      saveBtn.addEventListener('click', function () {
        sync();
        var text = area.textContent.replace(/\s+/g, ' ').trim();
        if (!text && !area.querySelector('img')) { say(T.snippetEmpty, true); return; }
        var name = window.prompt(T.snippetName, text.slice(0, 50));
        if (name === null || !name.trim()) { return; }
        postForm(snippetsUrl, { name: name.trim(), html: area.innerHTML }).then(function (r) {
          say(r.error || r.message, !!r.error);
          if (!r.error) { render(); }
        });
      });
      render();
    });
  };

  /* Carte Google Maps : fenêtre de saisie de l'adresse, puis insertion d'une carte statique et d'un bouton-lien */
  var mapsUrl = document.body.getAttribute('data-maps-url');
  var mapDialog = null;
  var openMapDialog = function (lang, insert) {
    if (!mapsUrl) { return; }
    if (!mapDialog) {
      mapDialog = document.createElement('dialog');
      mapDialog.className = 'mapdlg';
      mapDialog.setAttribute('aria-labelledby', 'mapdlg-title');
      mapDialog.innerHTML = '<form method="dialog" class="mapdlg__form">' +
        '<button type="button" class="about__close" data-close aria-label="' + T.close + '" title="' + T.close + '">✕</button>' +
        '<h2 id="mapdlg-title">' + T.mapTitle + '</h2>' +
        '<label class="field"><span>' + T.mapAddress + '</span><input name="address" maxlength="200" autocomplete="street-address" required></label>' +
        '<p class="hint">' + T.mapHint + '</p><p class="mapdlg__status" role="status"></p>' +
        '<div class="mapdlg__actions"><button type="button" class="btn btn--ghost" data-close>' + T.cancel + '</button>' +
        '<button type="submit" class="btn btn--primary">' + T.mapInsert + '</button></div></form>';
      document.body.appendChild(mapDialog);
      mapDialog.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { mapDialog.close(); }); });
    }
    var form = mapDialog.querySelector('form');
    var input = form.querySelector('input');
    var status = mapDialog.querySelector('.mapdlg__status');
    var submit = form.querySelector('[type=submit]');
    status.textContent = ''; status.classList.remove('is-error'); submit.disabled = false;
    form.onsubmit = function (ev) {
      ev.preventDefault();
      var address = input.value.replace(/\s+/g, ' ').trim();
      if (!address) { input.focus(); return; }
      submit.disabled = true;
      status.classList.remove('is-error');
      status.textContent = T.mapLoading;
      postForm(mapsUrl, { address: address, lang: lang }).then(function (r) {
        submit.disabled = false;
        if (!r.link) { status.classList.add('is-error'); status.textContent = r.error || T.requestFailed; return; }
        // Construction par le DOM : l'adresse saisie n'est jamais interprétée comme du HTML
        var box = document.createElement('div');
        box.className = 'te-map';
        if (r.url) {
          var img = document.createElement('img');
          img.className = 'te-map__img';
          img.src = r.url;
          img.alt = (lang === 'en' ? 'Map: ' : 'Plan : ') + address;
          img.width = 640; img.height = 320;
          box.appendChild(img);
        }
        var p = document.createElement('p');
        var a = document.createElement('a');
        a.className = 'te-map__btn';
        a.href = r.link;
        a.title = address;
        a.textContent = lang === 'en' ? 'Open in Google Maps' : 'Ouvrir dans Google Maps';
        p.appendChild(a);
        box.appendChild(p);
        mapDialog.close();
        insert(box.outerHTML + '<p><br></p>');
        if (r.warning || r.error) { window.alert(r.warning || r.error); }
      });
    };
    mapDialog.showModal();
    input.value = '';
    input.focus();
  };

  var uploadImage = function (fileObj) {
    var fd = new FormData();
    fd.append('image', fileObj);
    fd.append('_csrf', csrf());
    return fetch(document.body.getAttribute('data-upload-url'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) { window.alert(j.error); return null; }
        return j;
      })
      .catch(function () { window.alert(T.uploadFailed); return null; });
  };

  document.querySelectorAll('[data-editor]').forEach(initEditor);

  /* Images de fond (bandeau de la page d'inscription, aperçu) : la CSP interdit les styles en ligne */
  var applyBg = function (el, src) {
    el.style.backgroundImage = src ? 'url("' + String(src).replace(/["\\\n]/g, '') + '")' : '';
  };
  document.querySelectorAll('[data-bg]').forEach(function (el) { applyBg(el, el.getAttribute('data-bg')); });

  /* Bandeau de la page d'inscription : il garde les proportions de son image (affichée en « contain »),
     donc se retaille avec la fenêtre (dimensions fournies par le serveur, sinon lues au chargement) */
  document.querySelectorAll('[data-bg-fit]').forEach(function (el) {
    var fit = function (w, h) { if (w > 0 && h > 0) { el.style.aspectRatio = w + ' / ' + h; } };
    var known = (el.getAttribute('data-bg-size') || '').split(' ').map(Number);
    if (known.length === 2 && known[0] > 0 && known[1] > 0) { fit(known[0], known[1]); return; }
    var img = new Image();
    img.onload = function () { fit(img.naturalWidth, img.naturalHeight); };
    img.src = el.getAttribute('data-bg');
  });

  /* Image de bandeau de l'évènement */
  document.querySelectorAll('[data-banner]').forEach(function (box) {
    var value = box.querySelector('[data-banner-value]');
    var preview = box.querySelector('[data-banner-preview]');
    var empty = box.querySelector('.banner__empty');
    var fileIn = box.querySelector('[data-banner-file]');
    var removeBtn = box.querySelector('[data-banner-remove]');
    var set = function (url) {
      value.value = url || '';
      applyBg(preview, url);
      empty.hidden = !!url;
      removeBtn.hidden = !url;
    };
    box.querySelector('[data-banner-choose]').addEventListener('click', function () { fileIn.click(); });
    fileIn.addEventListener('change', function () {
      if (!fileIn.files.length) { return; }
      uploadImage(fileIn.files[0]).then(function (j) { if (j) { set(j.url); } }).finally(function () { fileIn.value = ''; });
    });
    removeBtn.addEventListener('click', function () { set(''); });
  });

  /* Onglets d'informations : deux listes (français / anglais) toujours synchronisées */
  document.querySelectorAll('[data-event-form]').forEach(function (form) {
    var boxes = form.querySelectorAll('[data-sections]');
    if (!boxes.length) { return; }
    var MAX = 16;
    var listOf = function (lang) { return form.querySelector('[data-sections][data-lang="' + lang + '"] [data-sections-list]'); };
    var items = function (lang) { return Array.prototype.slice.call(listOf(lang).children); };
    var keys = function (lang) { return items(lang).map(function (li) { return li.getAttribute('data-section'); }); };
    var langs = ['fr', 'en'];
    var refresh = function () {
      var n = items('fr').length;
      form.querySelectorAll('[data-sections-count]').forEach(function (c) { c.textContent = n + ' / ' + MAX; });
      form.querySelectorAll('[data-section-add]').forEach(function (b) { b.disabled = n >= MAX; });
    };
    var labelOf = function (key) {
      var titleIn = function (lang) {
        var li = listOf(lang).querySelector('[data-section="' + key + '"]');
        return li ? li.querySelector('[data-section-title]').value.trim() : '';
      };
      var fr = titleIn('fr'), en = titleIn('en');
      langs.forEach(function (lang) {
        var li = listOf(lang).querySelector('[data-section="' + key + '"]');
        if (!li) { return; }
        var lbl = li.querySelector('[data-section-label]');
        lbl.textContent = (lang === 'en' ? (en || fr) : fr) || lbl.getAttribute('data-empty');
      });
    };
    // Recopie l'ordre d'une liste dans l'autre (l'ordre envoyé au serveur est celui de la liste française)
    var mirrorFrom = function (lang) {
      var order = keys(lang);
      langs.forEach(function (other) {
        if (other === lang) { return; }
        var list = listOf(other);
        order.forEach(function (k) {
          var li = list.querySelector('[data-section="' + k + '"]');
          if (li) { list.appendChild(li); }
        });
      });
    };
    var setOneOpen = function (li, open) {
      li.querySelector('.section__body').hidden = !open;
      li.classList.toggle('is-open', open);
      li.querySelector('[data-section-handle]').setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    // Accordéon : un seul onglet d'informations ouvert à la fois (le même dans les deux langues)
    var setOpen = function (li, open) {
      var key = li.getAttribute('data-section');
      langs.forEach(function (l) {
        items(l).forEach(function (x) { setOneOpen(x, open && x.getAttribute('data-section') === key); });
      });
    };

    var wire = function (li) {
      var key = li.getAttribute('data-section');
      var lang = li.closest('[data-sections]').getAttribute('data-lang');
      var head = li.querySelector('[data-section-handle]');
      li.querySelectorAll('[data-editor]').forEach(initEditor);
      li.querySelector('[data-section-title]').addEventListener('input', function () { labelOf(key); });

      li.querySelector('[data-section-delete]').addEventListener('click', function (e) {
        e.stopPropagation();
        if (!window.confirm(T.sectionDelete)) { return; }
        langs.forEach(function (l) {
          var x = listOf(l).querySelector('[data-section="' + key + '"]');
          if (x) { x.remove(); }
        });
        refresh();
      });

      // Clic simple : ouvrir / fermer (accordéon). Appui long : déplacer dans la liste.
      var timer = null, dragging = false, suppressClick = false, startY = 0, startX = 0;
      head.addEventListener('click', function (e) {
        if (e.target.closest('[data-section-delete]')) { return; }
        if (suppressClick) { suppressClick = false; return; }
        setOpen(li, li.querySelector('.section__body').hidden);
      });
      head.addEventListener('keydown', function (e) {
        if (e.target !== head) { return; }
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setOpen(li, li.querySelector('.section__body').hidden); }
        // Déplacement au clavier : Alt + flèche haut / bas
        if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
          e.preventDefault();
          var sib = e.key === 'ArrowUp' ? li.previousElementSibling : li.nextElementSibling;
          if (sib) { li.parentNode.insertBefore(li, e.key === 'ArrowUp' ? sib : sib.nextElementSibling); mirrorFrom(lang); head.focus(); }
        }
      });
      // Les écouteurs de déplacement sont posés sur le document : déplacer l'élément dans la liste
      // ferait perdre la capture du pointeur.
      var onMove = function (e) {
        if (timer && (Math.abs(e.clientX - startX) > 8 || Math.abs(e.clientY - startY) > 8)) { clearTimeout(timer); timer = null; end(); return; }
        if (!dragging) { return; }
        e.preventDefault();
        var list = li.parentNode;
        var others = Array.prototype.slice.call(list.children).filter(function (x) { return x !== li; });
        var before = null;
        for (var i = 0; i < others.length; i++) {
          var r = others[i].getBoundingClientRect();
          if (e.clientY < r.top + r.height / 2) { before = others[i]; break; }
        }
        if (before !== li.nextElementSibling) { list.insertBefore(li, before); }
      };
      var end = function () {
        document.removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerup', end);
        document.removeEventListener('pointercancel', end);
        if (timer) { clearTimeout(timer); timer = null; }
        if (!dragging) { return; }
        dragging = false;
        suppressClick = true;
        setTimeout(function () { suppressClick = false; }, 0);
        li.classList.remove('is-dragging');
        li.parentNode.classList.remove('is-sorting');
        document.body.classList.remove('is-sorting');
        mirrorFrom(lang);
      };
      head.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || e.target.closest('[data-section-delete]')) { return; }
        startX = e.clientX; startY = e.clientY;
        document.addEventListener('pointermove', onMove, { passive: false });
        document.addEventListener('pointerup', end);
        document.addEventListener('pointercancel', end);
        timer = setTimeout(function () {
          timer = null;
          dragging = true;
          li.classList.add('is-dragging');
          li.parentNode.classList.add('is-sorting');
          document.body.classList.add('is-sorting');
        }, 400);
      });
      head.addEventListener('contextmenu', function (e) { if (dragging || timer) { e.preventDefault(); } });
    };

    langs.forEach(function (lang) { items(lang).forEach(wire); });
    form.querySelectorAll('[data-section-add]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (items('fr').length >= MAX) { return; }
        var lang = btn.closest('[data-sections]').getAttribute('data-lang');
        var key = 'n' + Date.now().toString(36) + Math.floor(Math.random() * 1e6).toString(36);
        var created = null;
        langs.forEach(function (l) {
          var tpl = document.getElementById('section-template-' + l);
          var holder = document.createElement('ol');
          holder.innerHTML = tpl.innerHTML.replace(/__KEY__/g, key);
          var li = holder.firstElementChild;
          listOf(l).appendChild(li);
          wire(li);
          if (l === lang) { created = li; }
        });
        refresh();
        setOpen(created, true);
        created.querySelector('[data-section-title]').focus();
      });
    });
    // Erreur sur les onglets : on ouvre le premier sans titre français (ou, à défaut, le premier)
    if (form.querySelector('.sections.has-error') && items('fr').length) {
      var bad = items('fr').filter(function (li) { return !li.querySelector('[data-section-title]').value.trim(); })[0];
      setOpen(bad || items('fr')[0], true);
    }
    refresh();
  });

  /* Fenêtre « À propos » (pied de page du back-office) : la touche Échap la ferme nativement */
  var about = document.querySelector('[data-about]');
  if (about && typeof about.showModal === 'function') {
    document.querySelectorAll('[data-about-open]').forEach(function (b) {
      b.addEventListener('click', function () { about.showModal(); });
    });
    about.querySelector('[data-about-close]').addEventListener('click', function () { about.close(); });
  } else {
    document.querySelectorAll('[data-about-open]').forEach(function (b) { b.hidden = true; });
  }

  /* Long appui puis glisser (ou Alt + flèches) pour réordonner les éléments d'une liste.
     Les écouteurs de déplacement sont posés sur le document : déplacer l'élément ferait perdre la capture du pointeur. */
  var makeSortable = function (item, handle, onDone) {
    var timer = null, dragging = false, startX = 0, startY = 0;
    item.suppressClick = false;
    var onMove = function (e) {
      if (timer && (Math.abs(e.clientX - startX) > 8 || Math.abs(e.clientY - startY) > 8)) { clearTimeout(timer); timer = null; end(); return; }
      if (!dragging) { return; }
      e.preventDefault();
      var list = item.parentNode;
      var others = Array.prototype.slice.call(list.children).filter(function (x) { return x !== item; });
      var before = null;
      for (var i = 0; i < others.length; i++) {
        var r = others[i].getBoundingClientRect();
        if (e.clientY < r.top + r.height / 2) { before = others[i]; break; }
      }
      if (before !== item.nextElementSibling) { list.insertBefore(item, before); }
    };
    var end = function () {
      document.removeEventListener('pointermove', onMove);
      document.removeEventListener('pointerup', end);
      document.removeEventListener('pointercancel', end);
      if (timer) { clearTimeout(timer); timer = null; }
      if (!dragging) { return; }
      dragging = false;
      item.suppressClick = true;
      setTimeout(function () { item.suppressClick = false; }, 0);
      item.classList.remove('is-dragging');
      item.parentNode.classList.remove('is-sorting');
      document.body.classList.remove('is-sorting');
      if (onDone) { onDone(); }
    };
    handle.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || e.target.closest('button, input, select, textarea, label')) { return; }
      startX = e.clientX; startY = e.clientY;
      document.addEventListener('pointermove', onMove, { passive: false });
      document.addEventListener('pointerup', end);
      document.addEventListener('pointercancel', end);
      timer = setTimeout(function () {
        timer = null; dragging = true;
        item.classList.add('is-dragging');
        item.parentNode.classList.add('is-sorting');
        document.body.classList.add('is-sorting');
      }, 400);
    });
    handle.addEventListener('contextmenu', function (e) { if (dragging || timer) { e.preventDefault(); } });
    handle.addEventListener('keydown', function (e) {
      if (e.target !== handle || !e.altKey || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) { return; }
      e.preventDefault();
      var sib = e.key === 'ArrowUp' ? item.previousElementSibling : item.nextElementSibling;
      if (sib) { item.parentNode.insertBefore(item, e.key === 'ArrowUp' ? sib : sib.nextElementSibling); handle.focus(); if (onDone) { onDone(); } }
    });
  };

  /* Questions du formulaire d'inscription (vue Détails) */
  document.querySelectorAll('[data-qfields]').forEach(function (box) {
    var form = box.closest('form');
    var list = box.querySelector('[data-qfields-list]');
    var MAX = parseInt(box.getAttribute('data-max'), 10) || 20;
    var addBtn = box.querySelector('[data-qfield-add]');
    var menu = box.querySelector('[data-qfield-menu]');
    var tpl = document.getElementById('qfield-template');
    var optTpl = document.getElementById('qopt-template');
    var uid = function (p) { return p + Date.now().toString(36) + Math.floor(Math.random() * 1e6).toString(36); };
    var items = function () { return Array.prototype.slice.call(list.children); };
    var refresh = function () {
      var n = items().length;
      box.querySelector('[data-qfields-count]').textContent = n + ' / ' + MAX;
      addBtn.disabled = n >= MAX;
    };
    var setOne = function (li, open) {
      li.querySelector('.qfield__body').hidden = !open;
      li.classList.toggle('is-open', open);
      li.querySelector('[data-qfield-handle]').setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    var setOpen = function (li, open) { items().forEach(function (x) { setOne(x, open && x === li); }); };
    var applyType = function (li) {
      var sel = li.querySelector('[data-qfield-type]');
      var type = sel.value;
      li.setAttribute('data-type', type);
      li.querySelectorAll('[data-for]').forEach(function (el) {
        var on = el.getAttribute('data-for').split(' ').indexOf(type) !== -1;
        el.hidden = !on;
      });
      li.querySelectorAll('[data-label-section]').forEach(function (sp) {
        sp.textContent = sp.getAttribute(type === 'section' ? 'data-label-section' : 'data-label-default');
      });
      var opt = sel.tagName === 'SELECT' ? sel.options[sel.selectedIndex] : null;
      if (opt) { li.querySelector('[data-qfield-icon]').title = opt.textContent; }
      var icons = { radio: '◉', select: '▾', checkbox: '☑', yesno: '±', text: 'T', textarea: '¶', number: '#', date: '▦', consent: '✓', section: '§' };
      li.querySelector('[data-qfield-icon]').textContent = icons[type] || '?';
      var req = li.querySelector('[data-qfield-required]');
      li.querySelector('[data-qfield-req]').hidden = !(type === 'consent' || (type !== 'section' && req.checked));
      // Une question à choix démarre avec deux options vides
      var opts = li.querySelector('[data-opts]');
      if (['radio', 'select', 'checkbox'].indexOf(type) !== -1 && opts && !opts.children.length) { addOpt(li); addOpt(li); }
    };
    var addOpt = function (li, value) {
      var holder = document.createElement('ol');
      holder.innerHTML = optTpl.innerHTML.replace(/__FKEY__/g, li.getAttribute('data-qfield')).replace(/__OKEY__/g, uid('n'));
      var row = holder.firstElementChild;
      li.querySelector('[data-opts]').appendChild(row);
      wireOpt(row);
      if (value) { row.querySelector('[data-opt-fr]').value = value; }
      return row;
    };
    var wireOpt = function (row) {
      var del = row.querySelector('[data-opt-delete]');
      if (del) { del.addEventListener('click', function () { row.remove(); }); }
      makeSortable(row, row.querySelector('[data-opt-handle]'));
      var fr = row.querySelector('[data-opt-fr]');
      // Coller plusieurs lignes : une option par ligne
      fr.addEventListener('paste', function (e) {
        var text = e.clipboardData && e.clipboardData.getData('text/plain');
        if (!text || text.indexOf('\n') === -1) { return; }
        e.preventDefault();
        var lines = text.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
        if (!lines.length) { return; }
        fr.value = lines.shift();
        var li = row.closest('[data-qfield]');
        var after = row;
        lines.forEach(function (l) { var r = addOpt(li, l); after.parentNode.insertBefore(r, after.nextElementSibling); after = r; });
      });
    };
    var wire = function (li) {
      var head = li.querySelector('[data-qfield-handle]');
      li.querySelectorAll('[data-editor]').forEach(initEditor);
      li.querySelectorAll('.qopt').forEach(wireOpt);
      var sel = li.querySelector('[data-qfield-type]');
      if (sel.tagName === 'SELECT') { sel.addEventListener('change', function () { applyType(li); }); }
      li.querySelector('[data-qfield-required]').addEventListener('change', function () { applyType(li); });
      li.querySelector('[data-opt-add]').addEventListener('click', function () { addOpt(li).querySelector('[data-opt-fr]').focus(); });
      var title = li.querySelector('[data-qfield-title]');
      var lbl = li.querySelector('[data-qfield-label]');
      title.addEventListener('input', function () { lbl.textContent = title.value.trim() || lbl.getAttribute('data-empty'); });
      li.querySelector('[data-qfield-delete]').addEventListener('click', function (e) {
        e.stopPropagation();
        if (!window.confirm(this.getAttribute('data-confirm-text'))) { return; }
        li.remove();
        refresh();
      });
      head.addEventListener('click', function (e) {
        if (e.target.closest('[data-qfield-delete]') || li.suppressClick) { return; }
        setOpen(li, li.querySelector('.qfield__body').hidden);
      });
      head.addEventListener('keydown', function (e) {
        if (e.target === head && !e.altKey && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); setOpen(li, li.querySelector('.qfield__body').hidden); }
      });
      makeSortable(li, head);
      applyType(li);
    };
    items().forEach(wire);
    var closeMenuQ = function () { menu.hidden = true; addBtn.setAttribute('aria-expanded', 'false'); };
    addBtn.addEventListener('click', function () {
      menu.hidden = !menu.hidden;
      addBtn.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
      if (!menu.hidden) { menu.querySelector('button').focus(); }
    });
    document.addEventListener('mousedown', function (e) { if (!menu.hidden && !menu.contains(e.target) && e.target !== addBtn) { closeMenuQ(); } });
    menu.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenuQ(); addBtn.focus(); } });
    menu.querySelectorAll('[data-add-type]').forEach(function (b) {
      b.addEventListener('click', function () {
        closeMenuQ();
        if (items().length >= MAX) { return; }
        var holder = document.createElement('ol');
        holder.innerHTML = tpl.innerHTML.replace(/__KEY__/g, uid('n'));
        var li = holder.firstElementChild;
        list.appendChild(li);
        li.querySelector('[data-qfield-type]').value = b.getAttribute('data-add-type');
        wire(li);
        refresh();
        setOpen(li, true);
        li.querySelector('[data-qfield-title]').focus();
      });
    });
    // Erreur sur une question : on l'ouvre
    var bad = list.querySelector('.qfield.has-error');
    if (bad) { setOpen(bad, true); }
    refresh();

    // Copie depuis un autre évènement : confirmation (les modifications non enregistrées sont perdues)
    var copyBtn = box.querySelector('[data-copy-fields]');
    if (copyBtn) {
      copyBtn.addEventListener('click', function (e) {
        if (!box.querySelector('#copy-from').value) { e.preventDefault(); box.querySelector('#copy-from').focus(); return; }
        if (!window.confirm(copyBtn.getAttribute('data-confirm-text'))) { e.preventDefault(); }
      });
    }

    // Aperçu du formulaire tel que le verra l'invité, d'après les réglages en cours (rien n'est enregistré)
    var prevBtn = box.querySelector('[data-form-preview]');
    var dlg = document.querySelector('[data-preview-dialog]');
    if (prevBtn && dlg && typeof dlg.showModal === 'function') {
      var bodyEl = dlg.querySelector('[data-preview-body]');
      var showLang = function (l) {
        dlg.querySelectorAll('[data-preview-lang-btn]').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-preview-lang-btn') === l); });
        bodyEl.querySelectorAll('[data-preview-lang]').forEach(function (s) { s.hidden = s.getAttribute('data-preview-lang') !== l; });
      };
      dlg.querySelectorAll('[data-preview-lang-btn]').forEach(function (b) { b.addEventListener('click', function () { showLang(b.getAttribute('data-preview-lang-btn')); }); });
      dlg.querySelector('[data-preview-close]').addEventListener('click', function () { dlg.close(); });
      prevBtn.addEventListener('click', function () {
        form.querySelectorAll('[data-editor]').forEach(function (w) { var a = w.querySelector('.editor__area'); w.querySelector('.editor__source').value = a.innerHTML; });
        var fd = new FormData(form);
        var m = form.getAttribute('action').match(/\/events\/(\d+)$/);
        if (m) { fd.append('event_id', m[1]); }
        bodyEl.textContent = T.loading;
        dlg.showModal();
        fetch(prevBtn.getAttribute('data-url'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
          .then(function (r) { return r.text(); })
          .then(function (html) { bodyEl.innerHTML = html; showLang('fr'); })
          .catch(function () { bodyEl.textContent = T.requestFailed; });
      });
    }
  });

  /* Liste des inscriptions : réponses d'un inscrit, colonnes de réponses */
  document.querySelectorAll('[data-answers-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var row = document.getElementById(b.getAttribute('data-answers-toggle'));
      row.hidden = !row.hidden;
      b.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
    });
  });
  document.querySelectorAll('form[data-autosubmit]').forEach(function (f) {
    f.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { f.submit(); }); });
  });

  /* Page d'inscription : le formulaire s'ouvre dans une fenêtre modale (sans JavaScript, il reste dans la page) */
  document.querySelectorAll('[data-regpanel]').forEach(function (panel) {
    if (typeof document.createElement('dialog').showModal !== 'function') { return; }
    var dlg = document.createElement('dialog');
    dlg.className = 'regdlg';
    dlg.setAttribute('aria-labelledby', 'regdlg-title');
    var head = document.createElement('div');
    head.className = 'regdlg__head';
    var h = document.createElement('h2');
    h.id = 'regdlg-title';
    h.textContent = panel.getAttribute('data-title');
    var x = document.createElement('button');
    x.type = 'button';
    x.className = 'about__close regdlg__close';
    x.textContent = '✕';
    x.setAttribute('aria-label', panel.getAttribute('data-close-label'));
    x.title = panel.getAttribute('data-close-label');
    head.append(h, x);
    var body = document.createElement('div');
    body.className = 'regdlg__body';
    panel.parentNode.insertBefore(dlg, panel);
    body.appendChild(panel);
    dlg.append(head, body);
    document.body.appendChild(dlg);
    document.documentElement.classList.add('has-regdlg');
    var opener = null;
    var open = function (e) {
      if (e) { e.preventDefault(); opener = e.currentTarget; }
      if (!dlg.open) { dlg.showModal(); }
      var first = panel.querySelector('.has-error input, .has-error select, .has-error textarea, input:not([type=hidden]):not([tabindex="-1"]), .regdone button');
      if (first) { first.focus(); }
    };
    var close = function () { dlg.close(); };
    dlg.addEventListener('close', function () {
      if (location.hash === '#inscription') { history.replaceState(null, '', location.pathname + location.search); }
      if (opener) { opener.focus(); }
    });
    x.addEventListener('click', close);
    panel.querySelectorAll('[data-reg-cancel]').forEach(function (b) { b.hidden = false; b.addEventListener('click', close); });
    document.querySelectorAll('[data-reg-open]').forEach(function (b) { b.addEventListener('click', open); });
    // « Autre (précisez) » : la zone de saisie suit la case
    panel.querySelectorAll('.qf__options').forEach(function (g) {
      var tog = g.querySelector('[data-other-toggle]');
      var txt = g.querySelector('.qf__othertext');
      if (!tog || !txt) { return; }
      var sync = function () { txt.disabled = !tog.checked; if (tog.checked && document.activeElement === tog) { txt.focus(); } };
      g.querySelectorAll('input[type=radio], input[type=checkbox]').forEach(function (i) { i.addEventListener('change', sync); });
      sync();
    });
    // Contrôles du navigateur (le serveur revérifie tout) : champs obligatoires, nombre de choix
    var formEl = panel.querySelector('form.regform');
    if (formEl) {
      formEl.addEventListener('submit', function (e) {
        var ok = true;
        formEl.querySelectorAll('fieldset.qf--checkbox').forEach(function (fs) {
          var n = fs.querySelectorAll('input[type=checkbox]:checked').length;
          var min = parseInt(fs.getAttribute('data-min') || '0', 10), max = parseInt(fs.getAttribute('data-max') || '0', 10);
          var bad = (fs.hasAttribute('data-required') && n === 0) || (min && n && n < min) || (max && n > max);
          fs.classList.toggle('has-error', !!bad);
          if (bad) { ok = false; }
        });
        if (!formEl.checkValidity()) { ok = false; formEl.reportValidity(); }
        if (!ok) { e.preventDefault(); var f = formEl.querySelector('.has-error input, :invalid'); if (f) { f.focus(); } }
      });
    }
    if (panel.hasAttribute('data-open') || location.hash === '#inscription') { open(); }
  });

  /* Onglets de la page d'inscription publique */
  document.querySelectorAll('[data-pubtabs]').forEach(function (box) {
    var tabs = Array.prototype.slice.call(box.querySelectorAll('[role=tab]'));
    var select = function (tab, focus) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).classList.toggle('is-active', on);
      });
      if (focus) { tab.focus(); }
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t, false); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (d) { e.preventDefault(); select(tabs[(i + d + tabs.length) % tabs.length], true); }
      });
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
