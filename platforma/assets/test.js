/* Platforma konkursowa Chipset: ekran testu.
   Zegar liczony względem czasu serwera, autozapis każdej odpowiedzi z kolejką w przeglądarce
   (odporny na chwilowy brak internetu), nawigacja po pytaniach, oznaczanie do sprawdzenia
   i dziennik aktywności (wyjście z karty, z pełnego ekranu, kopiowanie, wklejanie). */
(function () {
  'use strict';
  var root = document.getElementById('test');
  if (!root) return;

  var $ = function (sel, r) { return (r || document).querySelector(sel); };
  var $$ = function (sel, r) { return Array.prototype.slice.call((r || document).querySelectorAll(sel)); };
  var attempt = parseInt(root.dataset.attempt, 10);
  var deadline = parseInt(root.dataset.deadline, 10);
  var offset = parseInt(root.dataset.now, 10) - Date.now() / 1000; // różnica zegara serwera i komputera
  var csrf = document.querySelector('meta[name=csrf]').content;
  var KEY = 'chipset-' + attempt;
  var finished = false;

  var questions = $$('.q', root);
  var pads = $$('.pad', root);
  var total = questions.length;
  var current = 1;

  // ---------- Pamięć przeglądarki (kolejka zapisów, oznaczenia) ----------
  var store = {
    get: function (k, def) { try { var v = localStorage.getItem(KEY + '-' + k); return v ? JSON.parse(v) : def; } catch (e) { return def; } },
    set: function (k, v) { try { localStorage.setItem(KEY + '-' + k, JSON.stringify(v)); } catch (e) {} },
    del: function (k) { try { localStorage.removeItem(KEY + '-' + k); } catch (e) {} }
  };
  var pending = store.get('pending', {});   // { qid: odpowiedź } jeszcze niepotwierdzone przez serwer
  var flags = store.get('flags', {});
  var eventsQueue = store.get('events', []);

  // ---------- Odpowiedzi ----------
  function responseOf(q) {
    var type = q.dataset.type;
    if (type === 'short') {
      return { t: $('input[type=text]', q).value };
    }
    return { o: $$('input:checked', q).map(function (i) { return parseInt(i.value, 10); }) };
  }
  function isAnswered(q) {
    var r = responseOf(q);
    return r.t !== undefined ? r.t.trim() !== '' : r.o.length > 0;
  }
  function applyResponse(q, r) {
    if (q.dataset.type === 'short') {
      $('input[type=text]', q).value = r.t || '';
      return;
    }
    var chosen = (r.o || []).map(String);
    $$('input', q).forEach(function (i) { i.checked = chosen.indexOf(i.value) !== -1; });
  }
  function markOpts(q) {
    $$('.opt', q).forEach(function (o) { o.classList.toggle('checked', $('input', o).checked); });
  }
  function updatePads() {
    var n = 0;
    questions.forEach(function (q, i) {
      var a = isAnswered(q);
      if (a) n++;
      pads[i].classList.toggle('is-answered', a);
      pads[i].classList.toggle('is-flagged', !!flags[q.dataset.qid]);
      pads[i].classList.toggle('is-current', i + 1 === current);
      pads[i].setAttribute('aria-current', i + 1 === current ? 'step' : 'false');
      pads[i].setAttribute('aria-label', 'Pytanie ' + (i + 1) + (a ? ', z odpowiedzią' : ', bez odpowiedzi') + (flags[q.dataset.qid] ? ', oznaczone do sprawdzenia' : ''));
    });
    $('#answered-count').textContent = n;
    return n;
  }

  // Odpowiedzi z kolejki (np. zapisane przed utratą sieci) mają pierwszeństwo przed stanem z serwera.
  questions.forEach(function (q) {
    if (pending[q.dataset.qid]) applyResponse(q, pending[q.dataset.qid]);
    markOpts(q);
  });

  // ---------- Zapis ----------
  var stateEl = $('#save-state');
  function setState(cls, text) {
    stateEl.className = 'save-state ' + cls;
    $('.txt', stateEl).textContent = text;
  }
  var saving = false;
  var retry = 0;
  var retryTimer = null;
  var debounce = null;

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      keepalive: JSON.stringify(body).length < 60000,
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF': csrf },
      body: JSON.stringify(body)
    }).then(function (r) {
      if (r.status === 419 || r.redirected) throw { session: true };
      return r.json();
    });
  }

  function flush() {
    if (saving || finished) return Promise.resolve();
    var ids = Object.keys(pending);
    if (!ids.length && !eventsQueue.length) return Promise.resolve();
    saving = true;
    setState('saving', 'Zapisywanie…');
    var snapshot = {};
    ids.forEach(function (id) { snapshot[id] = JSON.stringify(pending[id]); });
    var answers = ids.map(function (id) { return { q: parseInt(id, 10), resp: pending[id] }; });
    var sendEvents = eventsQueue.slice();
    var work = answers.length ? post(root.dataset.save, { attempt: attempt, answers: answers }) : Promise.resolve({ ok: true, time: null });
    return work.then(function (d) {
      if (!d.ok && d.redirect) { goDone(d.redirect); return; }
      if (!d.ok) throw new Error(d.error || 'save');
      ids.forEach(function (id) {
        // Usuwamy z kolejki tylko to, co nie zmieniło się w trakcie wysyłania.
        if (pending[id] && JSON.stringify(pending[id]) === snapshot[id]) delete pending[id];
      });
      store.set('pending', pending);
      if (d.deadline) deadline = d.deadline;
      if (d.time) offset = d.time - Date.now() / 1000;
      return Promise.all(sendEvents.map(function (ev) { return post(root.dataset.event, ev).catch(function () {}); }));
    }).then(function () {
      eventsQueue.splice(0, sendEvents.length);
      store.set('events', eventsQueue);
      saving = false;
      retry = 0;
      var t = new Date();
      setState('ok', 'Zapisano o ' + t.toLocaleTimeString('pl-PL'));
      if (Object.keys(pending).length) flush();
    }).catch(function (err) {
      saving = false;
      if (err && err.session) {
        setState('error', 'Sesja wygasła. Zaloguj się ponownie: odpowiedzi czekają w przeglądarce.');
        return;
      }
      retry = Math.min(retry + 1, 6);
      setState('error', 'Brak połączenia. Odpowiedzi są bezpieczne w przeglądarce, ponawiam…');
      clearTimeout(retryTimer);
      retryTimer = setTimeout(flush, Math.min(15000, 1500 * retry));
    });
  }

  function queueAnswer(q, delay) {
    pending[q.dataset.qid] = responseOf(q);
    store.set('pending', pending);
    updatePads();
    clearTimeout(debounce);
    debounce = setTimeout(flush, delay || 0);
  }

  $('#q-stage').addEventListener('submit', function (e) { e.preventDefault(); });
  $('#q-stage').addEventListener('change', function (e) {
    var q = e.target.closest('.q');
    if (!q) return;
    markOpts(q);
    queueAnswer(q, 0);
  });
  $('#q-stage').addEventListener('input', function (e) {
    if (e.target.type !== 'text') return;
    queueAnswer(e.target.closest('.q'), 700);
  });
  window.addEventListener('online', function () { logEvent('online'); flush(); });
  window.addEventListener('offline', function () { logEvent('offline'); setState('error', 'Brak internetu. Odpowiedzi są bezpieczne w przeglądarce.'); });

  // ---------- Nawigacja ----------
  function show(n) {
    current = Math.max(1, Math.min(total, n));
    questions.forEach(function (q, i) { q.hidden = i + 1 !== current; });
    $('#prev').disabled = current === 1;
    $('#next').hidden = current === total;
    var flagBtn = $('#flag');
    var on = !!flags[questions[current - 1].dataset.qid];
    flagBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    $('span', flagBtn).textContent = on ? 'Oznaczone do sprawdzenia' : 'Oznacz do sprawdzenia';
    updatePads();
    window.scrollTo({ top: 0 });
  }
  $('#prev').addEventListener('click', function () { show(current - 1); });
  $('#next').addEventListener('click', function () { show(current + 1); });
  $('#pads').addEventListener('click', function (e) {
    var b = e.target.closest('[data-go]');
    if (b) show(parseInt(b.dataset.go, 10));
  });
  $('#flag').addEventListener('click', function () {
    var id = questions[current - 1].dataset.qid;
    if (flags[id]) delete flags[id]; else flags[id] = 1;
    store.set('flags', flags);
    show(current);
  });
  document.addEventListener('keydown', function (e) {
    if (e.target.matches('input[type=text], textarea') || e.altKey || e.ctrlKey || e.metaKey) return;
    if (document.querySelector('dialog[open]')) return;
    if (e.key === 'ArrowRight') { show(current + 1); }
    if (e.key === 'ArrowLeft') { show(current - 1); }
  });

  // ---------- Zegar ----------
  var timerEl = $('#timer');
  var timerVal = $('#timer-val');
  function left() { return deadline - (Date.now() / 1000 + offset); }
  function tick() {
    var s = Math.max(0, Math.ceil(left()));
    var h = Math.floor(s / 3600);
    var m = Math.floor((s % 3600) / 60);
    var sec = s % 60;
    timerVal.textContent = (h ? h + ':' + ('0' + m).slice(-2) : m) + ':' + ('0' + sec).slice(-2);
    timerEl.classList.toggle('warn', s <= 300 && s > 60);
    timerEl.classList.toggle('crit', s <= 60);
    timerEl.setAttribute('aria-label', 'Pozostały czas: ' + m + ' min ' + sec + ' s');
    if (s <= 0 && !finishing) finish(true);
  }
  setInterval(tick, 250);
  tick();

  // ---------- Zakończenie ----------
  var dialog = $('#finish-dialog');
  function goDone(url) {
    finished = true;
    store.del('pending');
    store.del('flags');
    store.del('events');
    window.location.replace(url || root.dataset.done);
  }
  var finishing = false;
  function waitIdle(ms) {
    return new Promise(function (resolve) {
      var t0 = Date.now();
      (function wait() {
        if (!saving || Date.now() - t0 > ms) resolve(); else setTimeout(wait, 100);
      })();
    });
  }
  function finish(auto) {
    if (finishing) return;
    finishing = true;
    setState('saving', 'Wysyłanie testu…');
    waitIdle(5000)
      .then(flush)
      .then(function () { return waitIdle(5000); })
      .then(function () {
        finished = true;
        return post(root.dataset.finish, { attempt: attempt, reason: auto ? 'time' : 'team' });
      })
      .then(function (d) { goDone(d.redirect); })
      .catch(function () {
        if (auto) {
          // Serwer sam zamknie test po upływie czasu i policzy zapisane odpowiedzi.
          setState('error', 'Czas minął. Brak połączenia, ale zapisane odpowiedzi zostaną policzone.');
          setTimeout(function () { goDone(); }, 6000);
        } else {
          finished = false;
          finishing = false;
          $('#finish-confirm').disabled = false;
          setState('error', 'Nie udało się wysłać testu: brak połączenia. Spróbuj ponownie za chwilę.');
        }
      });
  }
  $('#finish').addEventListener('click', function () {
    var n = updatePads();
    var missing = [];
    var flagged = [];
    questions.forEach(function (q, i) {
      if (!isAnswered(q)) missing.push(i + 1);
      if (flags[q.dataset.qid]) flagged.push(i + 1);
    });
    var txt = 'Odpowiedzi: ' + n + ' z ' + total + '.';
    if (missing.length) txt += ' Bez odpowiedzi: ' + missing.join(', ') + '.';
    if (flagged.length) txt += ' Oznaczone do sprawdzenia: ' + flagged.join(', ') + '.';
    $('#finish-summary').textContent = txt;
    dialog.showModal();
  });
  dialog.addEventListener('click', function (e) {
    if (e.target.closest('[data-close]')) dialog.close();
  });
  $('#finish-confirm').addEventListener('click', function () {
    this.disabled = true;
    dialog.close();
    finish(false);
  });

  // ---------- Dziennik aktywności ----------
  function logEvent(type, detail) {
    if (finished) return;
    var ev = { attempt: attempt, type: type, detail: detail || '' };
    post(root.dataset.event, ev).catch(function () {
      eventsQueue.push(ev);
      store.set('events', eventsQueue.slice(-100));
    });
  }
  var warn = $('#leave-warn');
  var hiddenAt = 0;
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      hiddenAt = Date.now();
      flush();
    } else if (hiddenAt) {
      var secs = Math.round((Date.now() - hiddenAt) / 1000);
      logEvent('hidden', 'poza testem ' + secs + ' s');
      hiddenAt = 0;
      warn.hidden = false;
    }
  });
  var blurAt = 0;
  window.addEventListener('blur', function () { blurAt = Date.now(); });
  window.addEventListener('focus', function () {
    if (blurAt && !hiddenAt) {
      var secs = Math.round((Date.now() - blurAt) / 1000);
      if (secs >= 2) {
        logEvent('blur', 'okno nieaktywne ' + secs + ' s');
        warn.hidden = false;
      }
    }
    blurAt = 0;
  });
  warn.addEventListener('click', function (e) { if (e.target.closest('[data-close-warn]')) warn.hidden = true; });
  ['copy', 'cut', 'paste', 'contextmenu'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      e.preventDefault();
      logEvent(type === 'cut' ? 'copy' : type);
    });
  });
  var fsBtn = $('#fs-btn');
  var wasFullscreen = false;
  if (!document.documentElement.requestFullscreen) fsBtn.hidden = true;
  fsBtn.addEventListener('click', function () {
    if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {});
  });
  document.addEventListener('fullscreenchange', function () {
    if (document.fullscreenElement) {
      wasFullscreen = true;
    } else if (wasFullscreen && !finished) {
      logEvent('fullscreen_exit');
    }
    fsBtn.hidden = !!document.fullscreenElement;
  });

  // Ponowne otwarcie strony testu (odświeżenie, nowa karta, inny komputer po zalogowaniu).
  if (store.get('opened', 0)) logEvent('reload');
  store.set('opened', 1);

  window.addEventListener('beforeunload', function (e) {
    if (!finished && Object.keys(pending).length) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  // Okresowe ponawianie zapisu (np. gdy przeglądarka nie zgłosiła powrotu sieci).
  setInterval(function () { if (Object.keys(pending).length || eventsQueue.length) flush(); }, 10000);

  show(1);
  if (Object.keys(pending).length || eventsQueue.length) flush();
})();
