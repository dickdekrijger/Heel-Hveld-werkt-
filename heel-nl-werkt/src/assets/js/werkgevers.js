// Werkgevers: pakketten, configurator en bureau-vergelijker. Prijzen gelijk aan App\Enums\Package.
(() => {
  const $ = (id) => document.getElementById(id);
  const eur = (n) => '€ ' + Math.round(n).toLocaleString('nl-NL');
  const PKGS = [
    { key: 'Klein', range: '1–2 vacatures online', price: 59, cv: false },
    { key: 'Middel', range: '3–10 vacatures online', price: 159, cv: true, popular: true },
    { key: 'Groot', range: '11–25 vacatures online', price: 259, cv: true },
    { key: 'Op maat', range: '26+ vacatures online', price: null, cv: true },
  ];
  let chosen = 'Middel';
  let rate = 20;

  const choose = (name) => {
    chosen = name;
    $('chosen-label').textContent = name;
    $('chosen-input').value = name;
    renderPkgs();
  };

  const renderPkgs = () => {
    const incl = $('incl').checked;
    $('pkgs').innerHTML = PKGS.map((p) => `
      <div class="card pkg${p.key === chosen ? ' chosen' : ''}">
        ${p.popular ? '<span class="ribbon">Meest gekozen</span>' : ''}
        <span style="font-weight: 700; font-size: 20px">${p.key}</span>
        <span class="price">${p.price ? eur(incl ? p.price * 1.21 : p.price) : 'Op aanvraag'}</span>
        <span class="small" style="font-size: 14px">${p.price ? 'per maand, ' + (incl ? 'incl.' : 'excl.') + ' btw' : 'neem contact op'}</span>
        <ul>
          <li>✓ ${p.range}</li>
          <li>✓ Eigen bedrijfspagina</li>
          <li style="color: ${p.cv ? 'var(--ink)' : 'var(--muted)'}">${p.cv ? '✓ Cv-database' : '– Geen cv-database'}</li>
          <li style="font-weight: 700">✓ Stages, vrijwilligerswerk en werkervaringsplekken gratis</li>
        </ul>
        <a href="#aanmelden" class="btn ${p.key === chosen ? '' : 'btn-ghost'}" data-pkg="${p.key}">${p.key === chosen ? 'Gekozen' : 'Kies ' + p.key}</a>
      </div>`).join('');
    $('pkgs').querySelectorAll('[data-pkg]').forEach((a) => a.addEventListener('click', () => choose(a.dataset.pkg)));
  };
  $('incl').addEventListener('change', renderPkgs);

  const advice = () => {
    const paid = +$('c-paid-in').value;
    const cv = $('c-cv').checked;
    if (paid === 0) return ['Gratis', 'Alleen stages, vrijwilligerswerk of werkervaringsplekken: die plaats je altijd gratis, zonder pakket.', 0];
    if (paid > 25) return ['Op maat', 'Meer dan 25 vacatures tegelijk. We maken een voorstel op maat.', null];
    if (paid > 10) return ['Groot', 'Tot 25 vacatures tegelijk, met cv-database.', 259];
    if (paid > 2 || cv) return ['Middel', paid <= 2 ? 'Je wilt de cv-database, die zit vanaf Middel in je pakket.' : 'Tot 10 vacatures tegelijk, met cv-database.', 159];
    return ['Klein', 'Tot 2 vacatures tegelijk online.', 59];
  };

  const update = () => {
    const [name, why, price] = advice();
    const free = +$('c-free-in').value;
    const boost = $('c-boost').checked ? rate * +$('c-days-in').value : 0;
    $('c-paid').textContent = $('c-paid-in').value;
    $('c-free').textContent = free;
    $('c-days').textContent = $('c-days-in').value;
    $('c-boost-opts').hidden = !$('c-boost').checked;
    const yearly = price == null ? null : price * 12;
    const total = yearly == null ? null : yearly + boost;
    $('a-name').textContent = name;
    $('a-why').textContent = why;
    $('a-month').textContent = price == null ? 'op aanvraag' : eur(price);
    $('a-year').textContent = yearly == null ? 'op aanvraag' : eur(yearly);
    $('a-boost').textContent = eur(boost);
    $('a-free').textContent = free + ' × € 0';
    $('a-total').textContent = total == null ? 'op aanvraag' : eur(total);
    $('a-incl').textContent = total == null ? 'op aanvraag' : eur(total * 1.21);
    $('a-choose').textContent = 'Kies ' + name;

    const salary = +$('b-sal-in').value, fee = +$('b-fee-in').value, hires = +$('b-hires-in').value;
    const bureau = (salary * fee / 100) * hires;
    const ours = yearly ?? 259 * 12;
    $('b-sal').textContent = eur(salary);
    $('b-fee').textContent = fee + '% van het jaarsalaris';
    $('b-hires').textContent = hires;
    $('b-bureau').textContent = eur(bureau);
    $('b-ours').textContent = eur(ours);
    $('b-pkg').textContent = name;
    $('b-bar').style.width = Math.min(100, (ours / Math.max(bureau, 1)) * 100) + '%';
    $('b-diff').textContent = bureau > ours
      ? 'Met jouw cijfers bespaar je ' + eur(bureau - ours) + ' per jaar.'
      : 'Met jouw cijfers is een bureau goedkoper. Bel ons gerust, dan kijken we samen wat past.';
  };
  ['c-paid-in', 'c-free-in', 'c-days-in', 'b-sal-in', 'b-fee-in', 'b-hires-in'].forEach((id) => $(id).addEventListener('input', update));
  ['c-cv', 'c-boost'].forEach((id) => $(id).addEventListener('change', update));
  document.querySelectorAll('#c-rates button').forEach((b) => b.addEventListener('click', () => {
    rate = +b.dataset.rate;
    document.querySelectorAll('#c-rates button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    update();
  }));
  $('a-choose').addEventListener('click', () => {
    const [name] = advice();
    choose(name === 'Gratis' ? 'Gratis (stages, vrijwilligerswerk en werkervaringsplekken)' : name);
  });

  // Gemeentelijst voor het aanmeldformulier
  if (window.HNW_GEMEENTEN) {
    const dl = document.createElement('datalist');
    dl.id = 'gemeenten-lijst';
    dl.innerHTML = window.HNW_GEMEENTEN.map((g) => `<option value="${g.short.replace(/"/g, '&quot;')}">`).join('');
    document.body.appendChild(dl);
  }

  renderPkgs();
  update();
})();
