// Kaart: regio-filter, tooltip, keuze van een niet-aangesloten gemeente en de lijst van A tot Z.
(() => {
  const all = window.HNW_GEMEENTEN || [];
  const byName = new Map(all.map((g) => [g.name, g]));
  const svg = document.getElementById('nl-kaart');
  if (!svg) return;
  const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const REGIO = { N: 'Noord', O: 'Oost', Z: 'Zuid', W: 'West' };
  let regio = 'alle';
  let letter = 'A';

  // Tooltip bij hover
  const inner = document.getElementById('map-inner');
  const tip = document.getElementById('map-tip');
  const place = (el, g) => {
    el.style.left = (g.x / 8) + '%';
    el.style.top = (g.y / 9.48) + '%';
  };
  const nl = (n) => n.toLocaleString('nl-NL');
  const tipHtml = (g, sticky) => {
    if (!g.domain) return `<strong>${esc(g.short)}</strong><span>Nog niet aangesloten. Klik om te stemmen.</span>`;
    const nums = g.v === undefined ? '<span>Aantallen volgen</span>'
      : `<span class="nums"><span><b>${nl(g.c)}</b> ${g.c === 1 ? 'bedrijf' : 'bedrijven'}</span><span><b>${nl(g.v)}</b> ${g.v === 1 ? 'vacature' : 'vacatures'}</span></span>`;
    const go = sticky ? `<a class="btn btn-sun" href="https://${g.domain}">Naar ${esc(g.domain)} ↗</a>` : `<span class="go">Klik om erheen te gaan ↗</span>`;
    return `<strong>Heel ${esc(g.short)} Werkt</strong>${nums}${go}`;
  };
  let sticky = null;
  const showTip = (g, x, y, isSticky) => {
    tip.innerHTML = tipHtml(g, isSticky);
    tip.classList.toggle('sticky', isSticky);
    const w = inner.clientWidth;
    tip.style.left = Math.min(Math.max(x, 120), w - 120) + 'px';
    tip.style.top = y + 'px';
    tip.hidden = false;
  };
  const posOf = (e) => { const box = inner.getBoundingClientRect(); return [e.clientX - box.left, e.clientY - box.top]; };
  svg.addEventListener('mousemove', (e) => {
    if (sticky) return;
    const el = e.target.closest('[data-naam]');
    if (!el) { tip.hidden = true; return; }
    showTip(byName.get(el.dataset.naam), ...posOf(e), false);
  });
  svg.addEventListener('mouseleave', () => { if (!sticky) tip.hidden = true; });
  // Op een touchscreen: eerste tik toont de popup met de aantallen, de knop daarin opent de site.
  svg.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-naam]');
    if (!a || !window.matchMedia('(hover: none)').matches) return;
    e.preventDefault();
    sticky = byName.get(a.dataset.naam);
    showTip(sticky, ...posOf(e), true);
  });
  document.addEventListener('click', (e) => {
    if (sticky && !tip.contains(e.target) && !e.target.closest('#nl-kaart a')) { sticky = null; tip.hidden = true; }
  });

  // Actuele aantallen ophalen (de server ververst ze elk uur); de ingebouwde cijfers blijven de terugval.
  fetch('/api/stats').then((r) => (r.ok ? r.json() : null)).then((data) => {
    if (!data || !data.per_domein) return;
    all.forEach((g) => { const s = g.domain && data.per_domein[g.domain]; if (s) [g.c, g.v] = s; });
  }).catch(() => {});

  // Keuze-paneel voor een gemeente zonder vacaturebank
  const panel = document.getElementById('keuze');
  const uitleg = document.getElementById('uitleg');
  const pin = document.getElementById('map-pin');
  const stem = document.getElementById('keuze-stem');
  const choose = (g) => {
    if (g.domain) { window.location.href = 'https://' + g.domain; return; }
    document.getElementById('keuze-naam').textContent = g.short;
    document.getElementById('keuze-tag').textContent = 'Nog niet aangesloten · regio ' + g.region;
    const near = all.filter((o) => o.domain).map((o) => ({ o, d: Math.hypot(o.x - g.x, o.y - g.y) })).sort((a, b) => a.d - b.d).slice(0, 4);
    document.getElementById('keuze-buren').innerHTML = near.map(({ o }) => `<li><a href="https://${o.domain}"><span><strong>Heel ${esc(o.short)} Werkt</strong><span class="sub">${o.domain}</span></span><span class="go">↗</span></a></li>`).join('');
    stem.disabled = false;
    stem.textContent = 'Ja, ik wil dit hier';
    stem.onclick = () => window.HNW.vote(g, stem);
    pin.querySelector('b').textContent = g.short;
    place(pin, g);
    pin.hidden = false;
    panel.hidden = false;
    uitleg.hidden = true;
    if (window.innerWidth < 900) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };
  document.getElementById('keuze-sluit').addEventListener('click', () => { panel.hidden = true; pin.hidden = true; uitleg.hidden = false; });
  svg.addEventListener('click', (e) => {
    const off = e.target.closest('.off');
    if (off) choose(byName.get(off.dataset.naam));
  });
  document.addEventListener('hnw:kies', (e) => choose(e.detail));

  // Regio's
  const regios = document.querySelectorAll('#regios button');
  const counts = { alle: all.filter((g) => g.domain).length };
  Object.keys(REGIO).forEach((k) => { counts[k] = all.filter((g) => g.domain && g.region === REGIO[k]).length; });
  regios.forEach((b) => {
    b.insertAdjacentHTML('beforeend', ` <span style="font-weight: 500; opacity: .8">(${counts[b.dataset.regio]})</span>`);
    b.addEventListener('click', () => {
      regio = b.dataset.regio;
      regios.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      svg.classList.remove('f-N', 'f-O', 'f-Z', 'f-W');
      if (regio !== 'alle') svg.classList.add('f-' + regio);
      renderAz();
    });
  });

  // A tot Z
  const keyOf = (g) => g.short.replace(/^'s-/, '').toUpperCase()[0];
  const lettersEl = document.getElementById('letters');
  const lijst = document.getElementById('az-lijst');
  const telling = document.getElementById('az-telling');
  const renderAz = () => {
    const pool = all.filter((g) => regio === 'alle' || g.region === REGIO[regio]);
    const has = new Set(pool.map(keyOf));
    if (!has.has(letter)) letter = [...has].sort()[0];
    lettersEl.innerHTML = 'ABCDEFGHIJKLMNOPRSTUVWZ'.split('').map((c) => `<button type="button" data-l="${c}" aria-pressed="${c === letter}"${has.has(c) ? '' : ' disabled'}>${c}</button>`).join('');
    lettersEl.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => { letter = b.dataset.l; renderAz(); }));
    const items = pool.filter((g) => keyOf(g) === letter).sort((a, b) => a.short.localeCompare(b.short, 'nl'));
    lijst.innerHTML = items.map((g) => g.domain
      ? `<li><a href="https://${g.domain}"><span><strong>Heel ${esc(g.short)} Werkt</strong><span class="sub">${g.domain}${g.v === undefined ? '' : ` · ${nl(g.c)} bedrijven · ${nl(g.v)} vacatures`}</span></span><span aria-hidden="true" style="color: var(--navy); font-weight: 700">↗</span></a></li>`
      : `<li><button type="button" data-naam="${esc(g.name)}"><span><strong>${esc(g.short)}</strong><span class="sub">Nog niet aangesloten</span></span><span class="link-strong">Stem</span></button></li>`).join('');
    lijst.querySelectorAll('button[data-naam]').forEach((b) => b.addEventListener('click', () => {
      choose(byName.get(b.dataset.naam));
      document.getElementById('keuze').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
    telling.textContent = `${items.length} gemeenten met de ${letter}${regio === 'alle' ? '' : ' in regio ' + REGIO[regio]}`;
  };
  renderAz();
})();
