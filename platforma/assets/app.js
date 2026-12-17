/* Platforma konkursowa Chipset: skrypty panelu (bez bibliotek zewnętrznych).
   Potwierdzenia, powiększanie zdjęć, wgrywanie zdjęć (przeciągnij, kliknij, Ctrl+V), edytor pytań, monitor. */
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // Potwierdzenie przed nieodwracalną akcją.
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  }, true);

  // Powiększanie ilustracji.
  var lb = null;
  function openZoom(src, alt) {
    if (!lb) {
      lb = document.createElement('dialog');
      lb.className = 'lb';
      lb.innerHTML = '<figure><img alt=""><figcaption></figcaption></figure><button type="button" class="x" aria-label="Zamknij powiększenie">✕</button>';
      document.body.appendChild(lb);
      lb.querySelector('.x').addEventListener('click', function () { lb.close(); });
      lb.addEventListener('click', function (e) { if (e.target === lb || e.target.tagName === 'FIGURE') lb.close(); });
    }
    var img = lb.querySelector('img');
    img.src = src;
    img.alt = alt || '';
    lb.querySelector('figcaption').textContent = alt || '';
    lb.showModal();
  }
  window.chipsetZoom = openZoom;
  document.addEventListener('click', function (e) {
    var z = e.target.closest('[data-zoom]');
    if (z) {
      e.preventDefault();
      openZoom(z.getAttribute('data-zoom'), z.getAttribute('data-alt'));
    }
  });

  // Pola na zdjęcia: podgląd, przeciąganie, wklejanie ze schowka.
  var lastDrop = null;
  function setFile(drop, file) {
    var input = drop.querySelector('input[type=file]');
    if (!input || !file) return;
    try {
      var dt = new DataTransfer();
      dt.items.add(file);
      input.files = dt.files;
    } catch (err) { return; }
    showPreview(drop, file);
  }
  function showPreview(drop, file) {
    var img = drop.querySelector('.drop-preview');
    drop.classList.add('has-file');
    if (img && file && /^image\//.test(file.type)) {
      img.src = URL.createObjectURL(file);
      img.hidden = false;
    }
    var txt = drop.querySelector('.drop-text span');
    if (txt && file) txt.textContent = 'Wybrano: ' + (file.name || 'obraz ze schowka');
  }
  function initDrop(drop) {
    if (drop.dataset.ready) return;
    drop.dataset.ready = '1';
    var input = drop.querySelector('input[type=file]');
    input.addEventListener('change', function () { if (input.files[0]) showPreview(drop, input.files[0]); });
    input.addEventListener('focus', function () { lastDrop = drop; });
    drop.addEventListener('mouseenter', function () { lastDrop = drop; });
    ['dragenter', 'dragover'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      drop.addEventListener(ev, function () { drop.classList.remove('over'); });
    });
    drop.addEventListener('drop', function (e) {
      e.preventDefault();
      if (e.dataTransfer.files[0]) setFile(drop, e.dataTransfer.files[0]);
    });
  }
  $$('[data-drop]').forEach(initDrop);
  document.addEventListener('paste', function (e) {
    var editor = $('#editor');
    if (!editor || !e.clipboardData) return;
    var items = Array.prototype.slice.call(e.clipboardData.items || []);
    var item = items.filter(function (i) { return i.kind === 'file' && /^image\//.test(i.type); })[0];
    if (!item) return;
    e.preventDefault();
    var target = (lastDrop && document.body.contains(lastDrop)) ? lastDrop : editor.querySelector('[data-drop]');
    var f = item.getAsFile();
    var named = new File([f], 'zrzut-ekranu.png', { type: f.type });
    setFile(target, named);
  });

  // Edytor pytania.
  var editor = $('#editor');
  if (editor) {
    var list = $('#opt-list');
    var letters = 'ABCDEFGHIJ';
    var typeOf = function () { return editor.dataset.type; };
    var refresh = function () {
      $$('.opt-row', list).forEach(function (row, i) {
        var l = row.querySelector('.letter');
        if (l) l.textContent = letters[i] || '';
        row.classList.toggle('is-correct', row.querySelector('.correct input').checked);
      });
    };
    $$('input[name=type]', editor).forEach(function (r) {
      r.addEventListener('change', function () {
        editor.dataset.type = r.value;
        if (r.value === 'single') {
          var checked = $$('.correct input:checked', list);
          checked.slice(1).forEach(function (c) { c.checked = false; });
        }
        refresh();
      });
    });
    list.addEventListener('change', function (e) {
      if (e.target.matches('.correct input') && e.target.checked && typeOf() === 'single') {
        $$('.correct input', list).forEach(function (c) { if (c !== e.target) c.checked = false; });
      }
      refresh();
    });
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove-opt]');
      if (!b) return;
      if ($$('.opt-row', list).length <= 2) {
        window.alert('Pytanie musi mieć co najmniej dwie odpowiedzi.');
        return;
      }
      b.closest('.opt-row').remove();
      refresh();
    });
    var n = 0;
    $('#add-opt').addEventListener('click', function () {
      var key = 'n' + Date.now().toString(36) + (n++);
      var html = $('#opt-tpl').innerHTML.replace(/__KEY__/g, key);
      list.insertAdjacentHTML('beforeend', html);
      var row = list.lastElementChild;
      initDrop(row.querySelector('[data-drop]'));
      row.querySelector('input[name$="[body]"]').focus();
      refresh();
    });
    refresh();
  }

  // Zadania praktyczne w ustawieniach etapu.
  var addTask = $('#add-task');
  if (addTask) {
    var i = 1000;
    addTask.addEventListener('click', function () {
      $('#task-list').insertAdjacentHTML('beforeend', $('#task-tpl').innerHTML.replace(/__I__/g, String(i++)));
      $('#task-list').lastElementChild.querySelector('input:not([type=hidden])').focus();
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-remove-row]');
    if (b) b.closest('li').remove();
  });

  // Losowanie kodu dostępu.
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-gen-code]');
    if (!b) return;
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    var arr = new Uint32Array(6);
    window.crypto.getRandomValues(arr);
    var code = '';
    arr.forEach(function (v) { code += chars[v % chars.length]; });
    $(b.getAttribute('data-gen-code')).value = code;
  });

  // Zaznacz wszystkie i liczniki zaznaczonych.
  var updateCounts = function () {
    $$('[data-count-checked]').forEach(function (el) {
      el.textContent = $$('input[name="' + el.getAttribute('data-count-checked') + '"]:checked').length;
    });
  };
  document.addEventListener('change', function (e) {
    var all = e.target.closest('[data-check-all]');
    if (all) {
      $$('input[name="' + all.getAttribute('data-check-all') + '"]').forEach(function (c) { c.checked = all.checked; });
    }
    if (e.target.type === 'checkbox') updateCounts();
    if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
  });
  updateCounts();

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-print]')) window.print();
  });

  // Jedno kliknięcie wystarczy: blokada podwójnego wysłania formularza.
  $$('form[data-once]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('[type=submit]');
      if (b) setTimeout(function () { b.disabled = true; }, 0);
    });
  });

  // Monitor na żywo.
  var mon = $('#monitor');
  if (mon) {
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var mmss = function (s) { s = Math.max(0, s | 0); return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); };
    var load = function () {
      fetch(mon.getAttribute('data-src'), { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) return;
          ['running', 'done', 'eligible', 'state', 'now'].forEach(function (k) {
            var el = mon.querySelector('[data-m="' + k + '"]');
            if (el) el.textContent = d[k];
          });
          var rows = d.rows.map(function (r) {
            var pct = r.total ? Math.round(100 * r.answered / r.total) : 0;
            var idle = r.idle != null && r.idle > 300;
            return '<tr class="' + (r.finished ? 'is-done' : '') + (idle ? ' is-idle' : '') + '">' +
              '<td><b>' + esc(r.team) + '</b><span class="sub">' + esc(r.school) + ', ' + esc(r.login) + '</span></td>' +
              '<td class="mono">' + esc(r.started) + '</td>' +
              '<td><span class="progress"><span class="bar"><i style="width:' + pct + '%"></i></span>' + r.answered + '/' + r.total + '</span></td>' +
              '<td>' + (r.finished ? '<span class="small">zakończony ' + esc(r.finished) + (r.reason === 'time' ? ' (czas)' : '') + '</span>' : '<span class="left' + (r.left < 300 ? ' low' : '') + '">' + mmss(r.left) + '</span>') + '</td>' +
              '<td>' + (r.idle == null ? '' : mmss(r.idle)) + '</td>' +
              '<td>' + (r.events ? '<span class="pill' + (r.events > 5 ? ' warn' : '') + '">' + r.events + '</span>' : '') + '</td>' +
              '<td><a href="' + esc(r.url) + '">Praca</a></td></tr>';
          });
          $('#monitor-rows').innerHTML = rows.join('') || '<tr><td colspan="7" class="small">Żadna drużyna nie rozpoczęła jeszcze tego etapu.</td></tr>';
        })
        .catch(function () {});
    };
    load();
    setInterval(load, 5000);
  }
})();
