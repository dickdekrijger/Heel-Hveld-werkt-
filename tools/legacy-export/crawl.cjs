// Alleen-lezen export van Heel Hardinxveld Werkt (site 1) uit de huidige backoffice.
// Opent lijsten (filter + 50 per pagina, alleen weergavestatus) en bewerkpagina's; slaat niets op.
const { chromium } = require('playwright');
const fs = require('fs');
const dir = process.env.EXPORT_DIR || __dirname + '/export';
fs.mkdirSync(dir, { recursive: true });
const B = 'https://heelhardinxveldwerkt.nl/beheer';
const only = process.argv.slice(2);

function decode(v) {
  if (Array.isArray(v)) {
    if (v.length === 2 && v[1] && typeof v[1] === 'object' && !Array.isArray(v[1]) && 's' in v[1]) return decode(v[0]);
    return v.map(decode);
  }
  if (v && typeof v === 'object') return Object.fromEntries(Object.entries(v).map(([k, x]) => [k, decode(x)]));
  return v;
}

const RESOURCES = [
  { name: 'sectors', path: '/sectors', edit: true },
  { name: 'users', path: '/users', edit: true },
  { name: 'vacancy-alerts', path: '/vacancy-alerts', filter: { site_id: '1' }, edit: false },
  { name: 'participation-requests', path: '/participation-requests', filter: { site_id: '1' }, edit: true },
  { name: 'participation-offers', path: '/participation-offers', filter: { site_id: '1' }, edit: true },
  { name: 'invoices', path: '/invoices', edit: true },
  { name: 'applications', path: '/applications', filter: { site_id: '1' }, edit: true },
  { name: 'vacancies', path: '/vacancies', filter: { site_id: '1' }, edit: true },
  { name: 'activities', path: '/activities', edit: false, maxPages: 20 },
  { name: 'companies', path: '/companies', filter: { site_id: '1' }, edit: true },
];

async function tableComponent(p) {
  return p.evaluate(() => {
    const el = [...document.querySelectorAll('[wire\\:snapshot]')].find((e) => e.getAttribute('wire:snapshot').includes('tableRecordsPerPage'));
    return el?.getAttribute('wire:id');
  });
}

async function readRows(p) {
  return p.evaluate(() => {
    const heads = [...document.querySelectorAll('.fi-ta-header-cell')].map((h) => h.innerText.trim());
    return {
      heads,
      rows: [...document.querySelectorAll('.fi-ta-row')].map((r) => ({
        links: [...new Set([...r.querySelectorAll('a[href]')].map((a) => a.href))],
        cells: [...r.querySelectorAll('td')].map((td) => {
          const icon = td.querySelector('.fi-icon');
          const t = td.innerText.trim();
          return t.startsWith('filament-tables::') || (!t && icon)
            ? (icon?.getAttribute('class') || '').includes('success') ? '✓' : (icon ? '✗' : '')
            : t;
        }),
        img: r.querySelector('td img')?.src || null,
      })),
      overview: document.querySelector('.fi-pagination-overview')?.innerText || '',
    };
  });
}

async function crawlList(p, res) {
  await p.goto(B + res.path, { waitUntil: 'networkidle' });
  const id = await tableComponent(p);
  await p.evaluate(async ({ id, filter }) => {
    const c = window.Livewire.find(id);
    c.set('tableRecordsPerPage', 50, false);
    for (const [k, v] of Object.entries(filter || {})) c.set(`tableFilters.${k}.value`, v, false);
    // spamfilter e.d. leeg: alles tonen
    await c.$refresh();
  }, { id, filter: res.filter });
  await p.waitForTimeout(2500);
  const all = [];
  let heads = [];
  for (let page = 1; page <= (res.maxPages || 999); page++) {
    if (page > 1) {
      await p.evaluate(async ({ id, page }) => { await window.Livewire.find(id).call('gotoPage', page, 'page'); }, { id, page });
      await p.waitForTimeout(1800);
    }
    const r = await readRows(p);
    heads = r.heads.length ? r.heads : heads;
    if (!r.rows.length) break;
    all.push(...r.rows);
    console.log(`  ${res.name} p${page}: ${r.rows.length} (${r.overview})`);
    const m = r.overview.match(/tot ([\d.,]+) van ([\d.,]+)/);
    if (m && m[1].replace(/[.,]/g, '') === m[2].replace(/[.,]/g, '')) break;
    if (!m) break;
  }
  return { heads, rows: all };
}

async function readEdit(p, url) {
  await p.goto(url, { waitUntil: 'domcontentloaded' });
  await p.waitForLoadState('networkidle').catch(() => {});
  return p.evaluate(() => {
    const snaps = [...document.querySelectorAll('[wire\\:snapshot]')].map((e) => JSON.parse(e.getAttribute('wire:snapshot')));
    const main = snaps.find((s) => s.data && s.data.data && s.memo.name.includes('Pages'));
    return main ? main.data.data : null;
  });
}

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1440, height: 900 }, storageState: process.env.STATE_FILE || __dirname + '/state.json' });
  const p = await ctx.newPage();
  for (const res of RESOURCES) {
    if (only.length && !only.includes(res.name)) continue;
    console.log('==', res.name);
    const list = await crawlList(p, res);
    const out = { heads: list.heads, rows: list.rows, records: {} };
    if (res.edit) {
      const urls = [...new Set(list.rows.map((r) => r.links.find((l) => l.startsWith(B + res.path + '/') && l.endsWith('/edit'))).filter(Boolean))];
      const pages = [p, await ctx.newPage(), await ctx.newPage()];
      let i = 0;
      await Promise.all(pages.map(async (pg) => {
        while (i < urls.length) {
          const url = urls[i++];
          try { out.records[url] = decode(await readEdit(pg, url)); } catch (e) { out.records[url] = { __error: e.message }; }
          if (i % 50 === 0) console.log(`  ${res.name} details ${i}/${urls.length}`);
        }
      }));
      await Promise.all(pages.slice(1).map((pg) => pg.close()));
      console.log(`  ${res.name}: ${Object.keys(out.records).length} details`);
    }
    fs.writeFileSync(`${dir}/${res.name}.json`, JSON.stringify(out));
  }
  // Site-instellingen van Heel Hardinxveld Werkt
  if (!only.length || only.includes('site')) {
    const data = decode(await readEdit(p, B + '/sites/1/edit'));
    fs.writeFileSync(`${dir}/site.json`, JSON.stringify(data, null, 1));
    console.log('== site', Object.keys(data || {}).length, 'velden');
  }
  await b.close();
})();
