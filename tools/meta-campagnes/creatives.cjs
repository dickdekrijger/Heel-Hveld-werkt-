// Advertentiesjablonen voor de werkgeverscampagnes van Heel {Gemeente} Werkt.
// Elke functie geeft een complete HTML-pagina terug op CSS-maat; render.js maakt
// er een JPEG van op dubbele resolutie (1080 px breed).

const FONT = "'Plus Jakarta Sans', system-ui, sans-serif";

function esc(s) {
  return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function hex(h) {
  h = h.replace('#', '');
  return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
}

function tint(h, f = 0.62) {
  return '#' + hex(h).map((c) => Math.round(c + (255 - c) * f).toString(16).padStart(2, '0')).join('');
}

// Lichte huiskleuren (zoals geel) krijgen donkere tekst, de rest wit.
function ink(h) {
  const [r, g, b] = hex(h).map((c) => {
    c /= 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  const L = 0.2126 * r + 0.7152 * g + 0.0722 * b;
  // Drempel 3:1, zoals de lokale sites zelf witte tekst op hun huiskleur gebruiken.
  return (1.05 / (L + 0.05)) >= 3 ? "#ffffff" : "#1a1a1a";
}

// Tekstkleur van het bovenschrift op een donkere foto: licht, maar wel herkenbaar.
function eyebrow(h) {
  return tint(h);
}

function page(w, h, body) {
  return `<!doctype html><html lang="nl"><head><meta charset="utf-8">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
<style>html,body{margin:0;padding:0}*{box-sizing:border-box}</style></head>
<body><div id="ad" style="position:relative;width:${w}px;height:${h}px;overflow:hidden;font-family:${FONT}">${body}</div></body></html>`;
}

function photo(s, h = '100%') {
  return `<img src="${s.foto}" alt="" style="position:absolute;left:0;top:0;width:100%;height:${h};object-fit:cover;object-position:center 40%">
<div style="position:absolute;left:0;top:0;width:100%;height:${h};background:rgba(17,17,17,.55)"></div>`;
}

function logoChip(s, height, pad = '10px 14px', radius = 12, extra = '') {
  return `<div data-avoid style="background:#fff;border-radius:${radius}px;padding:${pad};${extra}"><img src="${s.logo}" alt="" style="display:block;height:${height}px;width:auto"></div>`;
}

function button(s, text, black = false) {
  const st = black ? 'background:#111;color:#fff' : `background:${s.kleur};color:${s.ink}`;
  return `<span style="${st};font-weight:700;font-size:17px;padding:13px 20px;border-radius:8px;white-space:nowrap">${esc(text)}</span>`;
}

const SENDER = `<span style="font-size:13px;color:rgba(255,255,255,.85);text-align:right;line-height:1.25">Een initiatief van<br>Heel NL Werkt</span>`;

// Drie werkgeversconcepten, feed 4:5 (540 x 675) en story 9:16 (540 x 960).
const CONCEPTS = {
  lokaal: (n) => ({ big: `Personeel uit ${n}?<br>Gewoon om de hoek.`, sub: 'Meld je bedrijf aan op de vacaturebank van je eigen gemeente.' }),
  gratis: () => ({ big: 'Stages plaatsen?<br>Altijd gratis.', sub: 'Ook vrijwilligerswerk en werkervaringsplekken, bij elk pakket.' }),
  geenfee: () => ({ big: 'Geen bemiddelingsfee.<br>Rechtstreeks contact.', sub: 'Geen concurrentie van recruitmentbureaus. Pakketten vanaf € 59 per maand.' }),
};

function concept(s, key, story = false) {
  const c = CONCEPTS[key](esc(s.naam));
  const w = 540, h = story ? 960 : 675;
  const logoTop = story ? 150 : 28;
  const textBottom = story ? 300 : 112;
  const btnBottom = story ? 220 : 36;
  return page(w, h, `${photo(s)}
<div style="position:absolute;left:28px;top:${logoTop}px">${logoChip(s, 40)}</div>
<div data-fit style="position:absolute;left:28px;right:28px;bottom:${textBottom}px;display:flex;flex-direction:column;gap:10px;color:#fff">
<p style="margin:0;font-size:14px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:${eyebrow(s.kleur)}">Voor ondernemers in ${esc(s.naam)}</p>
<p data-shrink style="margin:0;font-size:40px;line-height:1.06;font-weight:800;letter-spacing:-.01em">${c.big}</p>
<p style="margin:0;font-size:17px;line-height:1.35;font-weight:500;color:rgba(255,255,255,.92)">${c.sub}</p>
</div>
<div style="position:absolute;left:28px;right:28px;bottom:${btnBottom}px;display:flex;align-items:center;justify-content:space-between;gap:12px">
${button(s, 'Meld je bedrijf aan')}${SENDER}
</div>`);
}

function partners(s) {
  const card = (img, alt, label) => `<div style="display:flex;flex-direction:column;gap:6px;border:1px solid #e5e3df;border-radius:10px;padding:10px 12px">
<div style="height:46px;display:flex;align-items:center"><img src="${img}" alt="${esc(alt)}" style="max-height:46px;max-width:100%;width:auto;display:block"></div>
<p style="margin:0;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:${s.ink === '#ffffff' ? s.kleur : '#1a1a1a'}">${label}</p></div>`;
  const cards = [];
  if (s.gemeentelogo) cards.push(card(s.gemeentelogo, `Gemeente ${s.gemeente}`, 'De gemeente &amp; haar ondernemers'));
  cards.push(card(s.hnwLogo, 'Heel NL Werkt', 'Nationaal initiatief'));
  return `<div style="display:grid;grid-template-columns:repeat(${cards.length === 2 ? 2 : 1},minmax(0,1fr));gap:14px;${cards.length === 1 ? 'max-width:240px' : ''}">${cards.join('')}</div>`;
}

// Variant "Heel {Gemeente} Werkt centraal": groot logo, gemeente- en landelijk logo eronder.
function platform(s, story = false) {
  const w = 540, h = story ? 960 : 675, ph = story ? 540 : 390;
  return page(w, h, `<div style="position:absolute;left:0;top:0;width:${w}px;height:${ph}px;overflow:hidden;background:#2a2a2a">${photo(s)}
<span data-avoid style="position:absolute;left:28px;top:${story ? 140 : 26}px;background:${s.kleur};color:${s.ink};font-weight:800;font-size:14px;letter-spacing:.06em;text-transform:uppercase;padding:7px 12px;border-radius:6px">Nieuw in ${esc(s.naam)}</span>
<div data-fit style="position:absolute;left:28px;right:28px;bottom:26px;display:flex;flex-direction:column;align-items:flex-start;gap:14px;color:#fff">
<div data-shrink-box style="background:#fff;border-radius:14px;padding:18px 20px;box-shadow:0 8px 24px rgba(0,0,0,.35);max-width:100%"><img src="${s.logo}" alt="Heel ${esc(s.naam)} Werkt" style="display:block;height:140px;width:auto;max-width:100%;object-fit:contain"></div>
<p style="margin:0;font-size:20px;line-height:1.3;font-weight:700;text-shadow:0 1px 2px rgba(0,0,0,.4)">Het nieuwe werkplatform binnen de gemeente ${esc(s.gemeente)}.</p>
</div></div>
<div style="position:absolute;left:0;top:${ph}px;width:${w}px;bottom:0;padding:20px 28px 22px;display:flex;flex-direction:column;gap:14px;background:#fff;color:#1a1a1a">
<p style="margin:0;font-size:17px;font-weight:800">Samen aan de slag</p>
${partners(s)}
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
${button(s, 'Meld je bedrijf aan')}
<span style="font-size:13px;font-weight:600;color:#57534e;text-align:right;line-height:1.3">Voor ondernemers<br>in ${esc(s.naam)}</span>
</div></div>`);
}

// Carrouselkaarten 1:1 (540 x 540).
const CHECK = '<svg aria-hidden="true" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><path d="M5 12l5 5L20 7"></path></svg>';

function cardTop(s, i, dark = true, onBrand = true) {
  let pill = dark ? 'background:rgba(255,255,255,.22);color:#fff' : 'background:#f1efec;color:#57534e';
  if (dark && onBrand && s.ink !== '#ffffff') pill = 'background:rgba(0,0,0,.12);color:#1a1a1a';
  return `<div style="position:absolute;left:27px;right:27px;top:27px;display:flex;justify-content:space-between;align-items:center">
${logoChip(s, 42, '9px 13px', 10)}<span style="${pill};font-size:17px;font-weight:700;padding:6px 13px;border-radius:999px">${i}/5</span></div>`;
}

function logoRow(list, border) {
  return `<div style="display:flex;gap:12px">${list.slice(0, 3).map((c) => `<div style="width:96px;height:66px;background:#fff;${border ? 'border:1px solid #e5e3df;' : ''}border-radius:10px;display:flex;align-items:center;justify-content:center;padding:9px"><img src="${c.logo}" alt="${esc(c.naam)}" style="max-width:100%;max-height:48px;display:block"></div>`).join('')}</div>`;
}

function blackBtn(text) {
  return `<span style="background:#111;color:#fff;font-weight:700;font-size:20px;padding:14px 22px;border-radius:999px;white-space:nowrap">${esc(text)} ›</span>`;
}

function brandBtn(s, text) {
  return `<span style="background:${s.kleur};color:${s.ink};font-weight:700;font-size:20px;padding:14px 22px;border-radius:999px;white-space:nowrap">${esc(text)} ›</span>`;
}

function carouselA(s) {
  const n = esc(s.naam), K = s.kleur, T = s.ink;
  // Lange domeinnamen passen niet naast de knop: dan laten we het webadres weg.
  const url = s.domein.length > 26 ? '' : `<span style="font-size:15px;font-weight:600;color:${T === '#ffffff' ? 'rgba(255,255,255,.85)' : '#1a1a1a'}">${esc(s.domein)}</span>`;
  const sub = T === '#ffffff' ? 'rgba(255,255,255,.92)' : '#1a1a1a';
  const cards = [];
  cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:${K}"></div>${cardTop(s, 1)}
<div data-fit style="position:absolute;left:33px;right:33px;bottom:33px;display:flex;flex-direction:column;gap:16px;color:${T}">
<p data-shrink style="margin:0;font-size:45px;line-height:1.05;font-weight:800">Ontdek het werkplatform van ${n}.</p>
<p style="margin:0;font-size:20px;line-height:1.4;color:${sub}">Lokaal talent voor lokale bedrijven. Voor ondernemers die mensen uit de buurt zoeken.</p>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px">${blackBtn('Ontdek het platform')}${url}</div></div>`));
  cards.push(page(540, 540, `${photo(s)}${cardTop(s, 2, true, false)}
<div data-fit style="position:absolute;left:33px;right:33px;bottom:33px;display:flex;flex-direction:column;gap:12px;color:#fff">
<p style="margin:0;font-size:17px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:${eyebrow(K)}">Voor werkgevers in ${n}</p>
<p data-shrink style="margin:0;font-size:45px;line-height:1.05;font-weight:800">Personeel nodig? Kijk eens om de hoek.</p>
<p style="margin:0;font-size:20px;line-height:1.4;color:rgba(255,255,255,.92)">Je volgende collega woont misschien gewoon in ${n}.</p></div>`));
  const proof = s.bedrijven.length ? `<p style="margin:0;font-size:19px;line-height:1.4;color:#44403c">Claim je pagina en kies een pakket. Deze werkgevers gingen je voor:</p>${logoRow(s.bedrijven, true)}`
    : `<p style="margin:0;font-size:19px;line-height:1.4;color:#44403c">Claim je pagina, kies een pakket en wees een van de eerste werkgevers uit ${n}.</p>`;
  cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:#fff;border:1px solid #e5e3df"></div><div style="position:absolute;left:0;top:0;bottom:0;width:12px;background:${K}"></div>${cardTop(s, 3, false)}
<div data-fit style="position:absolute;left:45px;right:33px;bottom:33px;display:flex;flex-direction:column;gap:16px">
<p data-shrink style="margin:0;font-size:38px;line-height:1.08;font-weight:800;color:#1a1a1a">Je bedrijfspagina staat misschien al klaar.</p>
${proof}<div>${brandBtn(s, 'Claim je pagina')}</div></div>`));
  cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:${K}"></div>${cardTop(s, 4)}
<div data-fit style="position:absolute;left:33px;right:33px;bottom:33px;display:flex;flex-direction:column;gap:18px;color:${T}">
<p style="margin:0;font-size:40px;line-height:1.05;font-weight:800">Wat je krijgt</p>
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:13px;font-size:23px;font-weight:600">
<li style="display:flex;gap:14px;align-items:center">${CHECK}Alleen lokale werkgevers</li>
<li style="display:flex;gap:14px;align-items:center">${CHECK}Eigen bedrijfspagina</li>
<li style="display:flex;gap:14px;align-items:center">${CHECK}Stages en vrijwilligerswerk gratis</li>
<li style="display:flex;gap:14px;align-items:center">${CHECK}Geen bemiddelingsfee</li></ul></div>`));
  const strip = `<div style="display:flex;align-items:center;gap:14px;border-top:1px solid #ece9e4;padding-top:14px">
<span style="font-size:14px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#57534e">Samen aan de slag</span>
${s.gemeentelogo ? `<img src="${s.gemeentelogo}" alt="" style="height:38px;width:auto;display:block">` : ''}<img src="${s.hnwLogo}" alt="Heel NL Werkt" style="height:44px;width:auto;display:block"></div>`;
  cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:#fff;border:1px solid #e5e3df"></div>
<div style="position:absolute;inset:0;padding:39px 33px 27px;display:flex;flex-direction:column;justify-content:space-between">
<img data-avoid src="${s.logo}" alt="" style="display:block;height:110px;width:auto;max-width:100%;object-fit:contain;align-self:flex-start">
<div data-fit style="display:flex;flex-direction:column;gap:14px">
<p data-shrink style="margin:0;font-size:36px;line-height:1.1;font-weight:800;color:#1a1a1a">Doe mee met je eigen werkplatform.</p>
<p style="margin:0;font-size:19px;color:#44403c">Pakketten vanaf € 59 per maand · stages altijd gratis</p>
<div>${brandBtn(s, 'Meld je bedrijf aan')}</div></div>${strip}</div>`));
  return cards;
}

function carouselB(s) {
  const n = esc(s.naam), K = s.kleur, T = s.ink;
  const cards = [];
  cards.push(page(540, 540, `${photo(s)}${cardTop(s, 1, true, false)}
<div data-fit style="position:absolute;left:33px;right:33px;bottom:33px;display:flex;flex-direction:column;gap:14px;color:#fff">
<p style="margin:0;font-size:17px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:${eyebrow(K)}">Heel ${n} Werkt</p>
<p data-shrink style="margin:0;font-size:45px;line-height:1.05;font-weight:800">${s.bedrijven.length > 1 ? `Deze werkgevers uit ${n} doen al mee.` : s.bedrijven.length ? `Deze werkgever uit ${n} doet al mee.` : `Wie wordt de eerste werkgever uit ${n}?`}</p>
${s.bedrijven.length ? logoRow(s.bedrijven, false) : ''}
<p style="margin:0;font-size:22px;font-weight:700">${s.bedrijven.length ? 'Swipe en kijk wie →' : 'Swipe en doe mee →'}</p></div>`));
  // Minder dan 3 deelnemers: de lege plekken worden een uitnodiging ("Jouw bedrijf hier?").
  const slots = [...s.bedrijven.slice(0, 3)];
  while (slots.length < 3) slots.push(null);
  slots.forEach((c, i) => {
    if (!c) {
      cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:#fff;border:1px solid #e5e3df"></div>
<img src="${s.foto}" alt="" style="position:absolute;left:0;top:0;width:540px;height:255px;object-fit:cover"><div style="position:absolute;left:0;top:0;width:540px;height:255px;background:rgba(17,17,17,.35)"></div>
<div style="position:absolute;right:27px;top:27px;background:rgba(255,255,255,.9);color:#57534e;font-size:17px;font-weight:700;padding:6px 13px;border-radius:999px">${i + 2}/5</div>
<div style="position:absolute;left:50%;top:168px;transform:translateX(-50%);width:255px;height:144px;background:#fff;border:3px dashed ${T === '#ffffff' ? K : '#a8a29e'};border-radius:16px;box-shadow:0 8px 24px rgba(0,0,0,.18);display:flex;align-items:center;justify-content:center;padding:15px;font-size:22px;font-weight:800;color:${T === '#ffffff' ? K : '#57534e'}">Jouw logo hier</div>
<div style="position:absolute;left:33px;right:33px;top:333px;display:flex;flex-direction:column;align-items:center;gap:9px;text-align:center">
<p style="margin:0;font-size:16px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:${T === '#ffffff' ? K : '#1a1a1a'}">Nog een plek vrij</p>
<p data-shrink style="margin:0;font-size:33px;line-height:1.1;font-weight:800;color:#1a1a1a">Jouw bedrijf hier?</p>
<p style="margin:0;font-size:18px;line-height:1.4;color:#44403c">Meld je aan en doe mee met het werkplatform van ${n}.</p></div>
<div style="position:absolute;left:0;top:0;bottom:0;width:9px;background:${K}"></div>`));
      return;
    }
    cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:#fff;border:1px solid #e5e3df"></div>
<img src="${s.foto}" alt="" style="position:absolute;left:0;top:0;width:540px;height:255px;object-fit:cover"><div style="position:absolute;left:0;top:0;width:540px;height:255px;background:rgba(17,17,17,.35)"></div>
<div style="position:absolute;right:27px;top:27px;background:rgba(255,255,255,.9);color:#57534e;font-size:17px;font-weight:700;padding:6px 13px;border-radius:999px">${i + 2}/5</div>
<div style="position:absolute;left:50%;top:168px;transform:translateX(-50%);width:255px;height:144px;background:#fff;border:1px solid #e5e3df;border-radius:16px;box-shadow:0 8px 24px rgba(0,0,0,.18);display:flex;align-items:center;justify-content:center;padding:15px"><img src="${c.logo}" alt="${esc(c.naam)}" style="max-width:100%;max-height:108px;width:auto;height:auto;display:block"></div>
<div style="position:absolute;left:33px;right:33px;top:333px;display:flex;flex-direction:column;align-items:center;gap:9px;text-align:center">
<p style="margin:0;font-size:16px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:${T === '#ffffff' ? K : '#1a1a1a'}">Doet mee</p>
<p data-shrink style="margin:0;font-size:33px;line-height:1.1;font-weight:800;color:#1a1a1a">Welkom, ${esc(c.naam)}!</p>
<p style="margin:0;font-size:18px;line-height:1.4;color:#44403c">Weer een werkgever uit ${n} op het werkplatform van ${n}.</p></div>
<div style="position:absolute;left:0;top:0;bottom:0;width:9px;background:${K}"></div>`));
  });
  cards.push(page(540, 540, `<div style="position:absolute;inset:0;background:${K}"></div>
<div style="position:absolute;inset:0;padding:33px;display:flex;flex-direction:column;justify-content:space-between;color:${T}">
<div style="display:flex;justify-content:space-between;align-items:center">${logoChip(s, 42, '9px 13px', 10)}<span style="background:${T === '#ffffff' ? 'rgba(255,255,255,.22)' : 'rgba(0,0,0,.12)'};font-size:17px;font-weight:700;padding:6px 13px;border-radius:999px">5/5</span></div>
<div data-fit style="display:flex;flex-direction:column;gap:16px">
<p data-shrink style="margin:0;font-size:42px;line-height:1.06;font-weight:800">Werkgever in ${n}? Doe ook mee.</p>
<p style="margin:0;font-size:20px;line-height:1.4;color:${T === '#ffffff' ? 'rgba(255,255,255,.92)' : '#1a1a1a'}">Je bedrijfspagina staat misschien al klaar. Je hoeft alleen nog een pakket te kiezen.</p>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px">${blackBtn('Meld je bedrijf aan')}${s.domein.length > 26 ? '' : `<span style="font-size:15px;font-weight:600">${esc(s.domein)}</span>`}</div></div></div>`));
  return cards;
}

// Teksten bij de advertenties (primaire tekst, kop, beschrijving).
function copy(s) {
  const n = s.naam;
  const namen = s.bedrijven.slice(0, 3).map((c) => c.naam);
  const lijst = namen.length > 1 ? `${namen.slice(0, -1).join(', ')} en ${namen.at(-1)}` : namen[0];
  return {
    lokaal: { body: `Ondernemer in ${n}? Vind mensen die om de hoek wonen, op Heel ${n} Werkt: de vacaturebank van je eigen gemeente.`, title: 'Meld je bedrijf aan' },
    gratis: { body: `Stages, vrijwilligerswerk en werkervaringsplekken plaats je altijd gratis op Heel ${n} Werkt. Voor bedrijven en organisaties uit ${n}.`, title: 'Gratis beginnen' },
    geenfee: { body: `Geen fee per aanname en geen recruitmentbureaus ertussen. Op Heel ${n} Werkt heb je rechtstreeks contact met mensen uit ${n}.`, title: `Werven in ${n}` },
    platform: { body: `Nieuw in ${n}: Heel ${n} Werkt, het werkplatform binnen de gemeente. Ondernemer? Meld je bedrijf aan en vind mensen uit de buurt. Stages plaats je altijd gratis.`, title: `Nieuw: Heel ${n} Werkt` },
    carrouselA: {
      body: `Ontdek het werkplatform van ${n} en help mee om lokaal talent te behouden voor bedrijven uit ${n}.\n✔ Alleen lokale werkgevers\n✔ Eigen bedrijfspagina\n✔ Stages en vrijwilligerswerk altijd gratis`,
      cards: [`Het werkplatform van ${n}`, 'Werven om de hoek', 'Claim je bedrijfspagina', 'Alleen lokale werkgevers', 'Meld je bedrijf aan'],
    },
    carrouselB: {
      body: namen.length
        ? `${lijst} ${namen.length > 1 ? 'gingen' : 'ging'} je voor op Heel ${n} Werkt.\nBen je zelf werkgever in ${n} en wil je ook meedoen? Je bedrijfspagina staat misschien al klaar.\nEen initiatief van Heel NL Werkt en lokale ondernemers.`
        : `Wie wordt de eerste werkgever op Heel ${n} Werkt? Het werkplatform van ${n} staat klaar, nu de bedrijven nog.\nJe bedrijfspagina staat misschien al klaar.\nEen initiatief van Heel NL Werkt en lokale ondernemers.`,
      cards: [namen.length ? 'Zij doen al mee' : 'Wie wordt de eerste?', ...[0, 1, 2].map((i) => (namen[i] ? `Welkom, ${namen[i]}!` : 'Jouw bedrijf hier?')), 'Doe ook mee'],
    },
  };
}

module.exports = { concept, platform, carouselA, carouselB, copy, ink };
