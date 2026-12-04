// Gemeente zoeken: aangesloten gemeenten linken direct door, de rest kan een stem krijgen.
(() => {
  const all = window.HNW_GEMEENTEN || [];
  const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

  window.HNW = window.HNW || {};
  window.HNW.search = (term, limit = 6) => {
    const t = norm(term.trim());
    if (t.length < 2) return [];
    return all
      .map((g) => ({ g, i: Math.min(...[norm(g.short).indexOf(t), norm(g.name).indexOf(t)].map((n) => (n < 0 ? 999 : n))) }))
      .filter((x) => x.i < 999)
      .sort((a, b) => a.i - b.i || a.g.short.localeCompare(b.g.short, 'nl'))
      .slice(0, limit)
      .map((x) => x.g);
  };
  window.HNW.vote = async (g, button) => {
    button.disabled = true;
    try {
      await window.HNW.send('stem', { gemeente: g.name });
      button.textContent = 'Bedankt, je stem is geteld';
    } catch (err) {
      button.disabled = false;
      button.textContent = err.message;
    }
  };

  document.querySelectorAll('.js-finder').forEach((box) => {
    const input = box.querySelector('input');
    const list = box.querySelector('.results');
    const vote = box.querySelector('.js-vote');
    const pick = (g) => {
      list.hidden = true;
      input.value = g.short;
      if (box.dataset.event) {
        document.dispatchEvent(new CustomEvent(box.dataset.event, { detail: g }));
        return;
      }
      if (!vote) return;
      vote.hidden = false;
      vote.querySelector('.js-vote-name').textContent = g.short;
      const btn = vote.querySelector('.js-vote-btn');
      btn.disabled = false;
      btn.textContent = 'Ja, ik wil dit in ' + g.short;
      btn.onclick = () => window.HNW.vote(g, btn);
    };
    input.addEventListener('input', () => {
      if (vote) vote.hidden = true;
      const hits = window.HNW.search(input.value);
      list.innerHTML = hits.map((g, i) => g.domain
        ? `<li><a href="https://${g.domain}"><span><strong>Heel ${esc(g.short)} Werkt</strong><span class="sub">${g.domain}</span></span><span class="go">Naar de vacatures ↗</span></a></li>`
        : `<li class="off"><button type="button" data-i="${i}"><span><strong>${esc(g.short)}</strong><span class="sub">Nog niet aangesloten</span></span><span class="go">Stem</span></button></li>`).join('')
        || (input.value.trim().length >= 2 ? '<li style="padding: 14px 16px">Geen gemeente gevonden. Controleer de spelling.</li>' : '');
      list.hidden = list.innerHTML === '';
      list.querySelectorAll('button[data-i]').forEach((b) => b.addEventListener('click', () => pick(hits[+b.dataset.i])));
    });
    input.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      const first = list.querySelector('a, button');
      if (first) first.click();
    });
  });
})();
