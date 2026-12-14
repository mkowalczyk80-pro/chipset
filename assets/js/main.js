/* Wojewódzki Konkurs Informatyczny Chipset — skrypty strony.
   Strona działa także bez JavaScriptu; skrypt tylko ją usprawnia. */
{
  const root = document.documentElement;
  root.classList.add('js');

  /* Menu na telefonie */
  const menuBtn = document.querySelector('.menu-btn');
  const nav = document.getElementById('nav');
  if (menuBtn && nav) {
    menuBtn.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && nav.classList.contains('open')) {
        nav.classList.remove('open');
        menuBtn.setAttribute('aria-expanded', 'false');
        menuBtn.focus();
      }
    });
  }

  /* Harmonogram: zaznacz najbliższy etap i pokaż, ile dni zostało.
     Daty bierzemy z atrybutu datetime (RRRR-MM-DD). */
  const stops = [...document.querySelectorAll('.timeline li[data-end]')];
  if (stops.length) {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const next = stops.find(li => parse(li.dataset.end) >= today);
    if (next) {
      next.classList.add('next');
      const start = parse(next.dataset.start || next.dataset.end);
      const days = Math.round((start - today) / 86400000);
      const tag = document.createElement('span');
      tag.className = 'soon';
      if (days > 1) tag.textContent = 'Za ' + days + ' dni';
      else if (days === 1) tag.textContent = 'Jutro';
      else tag.textContent = 'Trwa teraz';
      next.appendChild(tag);
    }
  }

  /* Dioda stanu w nagłówku strony głównej: czy rejestracja trwa i ile dni zostało */
  const status = document.querySelector('.status[data-end]');
  if (status) {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const start = parse(status.dataset.start || status.dataset.end);
    const end = parse(status.dataset.end);
    const days = d => d === 1 ? '1 dzień' : d + ' dni';
    if (today < start) {
      status.textContent = 'Rejestracja grup rusza za ' + days(Math.round((start - today) / 86400000));
      status.classList.add('idle');
    } else if (today <= end) {
      const left = Math.round((end - today) / 86400000);
      status.textContent = left === 0 ? 'Rejestracja grup trwa: dziś ostatni dzień'
        : 'Rejestracja grup trwa: zostało ' + days(left + 1) + ', do ' + end.toLocaleDateString('pl-PL', { day: 'numeric', month: 'long', year: 'numeric' });
    } else {
      status.textContent = 'Rejestracja grup jest zamknięta';
      status.classList.add('idle');
    }
  }

  /* Galeria: wybór rocznika (adres #rok pozwala podlinkować album) */
  const albums = [...document.querySelectorAll('.album[id]')];
  const filters = [...document.querySelectorAll('.filters a')];
  if (albums.length && filters.length) {
    const show = id => {
      const target = albums.find(a => a.id === id) ? id : albums[0].id;
      albums.forEach(a => { a.hidden = a.id !== target; });
      filters.forEach(f => {
        const on = f.getAttribute('href') === '#' + target;
        f.classList.toggle('on', on);
        if (on) f.setAttribute('aria-current', 'true'); else f.removeAttribute('aria-current');
      });
    };
    show(location.hash.slice(1));
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));
  }

  /* Podgląd zdjęć (lightbox) dla linków z atrybutem data-lb */
  const links = [...document.querySelectorAll('a[data-lb]')];
  if (links.length && typeof HTMLDialogElement === 'function') {
    const dlg = document.createElement('dialog');
    dlg.className = 'lb';
    dlg.setAttribute('aria-label', 'Podgląd zdjęcia');
    dlg.innerHTML =
      '<figure><img alt=""><figcaption></figcaption></figure>' +
      '<button class="x" type="button" aria-label="Zamknij podgląd"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 5l14 14M19 5L5 19"/></svg></button>' +
      '<button class="prev" type="button" aria-label="Poprzednie zdjęcie"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 4l-8 8 8 8"/></svg></button>' +
      '<button class="next" type="button" aria-label="Następne zdjęcie"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 4l8 8-8 8"/></svg></button>';
    document.body.appendChild(dlg);
    const img = dlg.querySelector('img');
    const cap = dlg.querySelector('figcaption');
    let set = [], idx = 0;
    const render = () => {
      const a = set[idx];
      const thumb = a.querySelector('img');
      img.src = a.getAttribute('href');
      img.alt = thumb ? thumb.alt : '';
      cap.textContent = (a.dataset.caption || (thumb && thumb.alt) || '') + (set.length > 1 ? '  (' + (idx + 1) + ' z ' + set.length + ')' : '');
      dlg.querySelector('.prev').hidden = set.length < 2;
      dlg.querySelector('.next').hidden = set.length < 2;
    };
    const step = d => { idx = (idx + d + set.length) % set.length; render(); };
    links.forEach(a => a.addEventListener('click', e => {
      e.preventDefault();
      set = links.filter(l => l.dataset.lb === a.dataset.lb);
      idx = set.indexOf(a);
      render();
      dlg.showModal();
    }));
    dlg.querySelector('.x').addEventListener('click', () => dlg.close());
    dlg.querySelector('.prev').addEventListener('click', () => step(-1));
    dlg.querySelector('.next').addEventListener('click', () => step(1));
    dlg.addEventListener('click', e => { if (e.target === dlg || e.target.tagName === 'FIGURE') dlg.close(); });
    dlg.addEventListener('keydown', e => {
      if (e.key === 'ArrowLeft') step(-1);
      if (e.key === 'ArrowRight') step(1);
    });
    let x0 = null;
    dlg.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
    dlg.addEventListener('touchend', e => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
      x0 = null;
    });
  }

  /* Spis treści regulaminu: podświetl bieżący paragraf */
  const tocLinks = [...document.querySelectorAll('.toc a[href^="#"]')];
  if (tocLinks.length && 'IntersectionObserver' in window) {
    const map = new Map(tocLinks.map(a => [a.getAttribute('href').slice(1), a]));
    const tocObserver = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (en.isIntersecting) {
          tocLinks.forEach(a => a.classList.remove('on'));
          const a = map.get(en.target.id);
          if (a) a.classList.add('on');
        }
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    map.forEach((_, id) => { const el = document.getElementById(id); if (el) tocObserver.observe(el); });
  }
}
