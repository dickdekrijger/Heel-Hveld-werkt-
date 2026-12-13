// Maakt alle advertentiebeelden voor alle sites.
// Gebruik: node render.cjs [--golf 1] [--site heelamsterdamwerkt.nl] [--out output]
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const C = require('./creatives.cjs');

const args = process.argv.slice(2);
const opt = (k, d) => { const i = args.indexOf(k); return i >= 0 ? args[i + 1] : d; };
const OUT = opt('--out', path.join(__dirname, 'output'));
const onlyB = args.includes('--alleen-b');
const golfFilter = opt('--golf');
const siteFilter = opt('--site');

const dataUri = (p) => `data:image/${p.endsWith('.png') ? 'png' : 'jpeg'};base64,${fs.readFileSync(path.join(__dirname, p)).toString('base64')}`;
const HNW = dataUri('assets/hnw-logo.png');
// Bedrijven waarvan het logo op de site niet klopt: niet in advertenties gebruiken tot het is hersteld.
const EXCLUDE = ['/bedrijven/philipse-co-bv'];

// Verklein koppen tot ze niet meer tegen het logo of label aan lopen.
async function fit(page) {
  return page.evaluate(() => {
    const warn = [];
    const avoids = [...document.querySelectorAll('[data-avoid]')];
    const limit = avoids.length ? Math.max(...avoids.map((e) => e.getBoundingClientRect().bottom)) + 14 : 0;
    const ad = document.getElementById('ad').getBoundingClientRect();
    for (const box of document.querySelectorAll('[data-fit]')) {
      const shrink = box.querySelector('[data-shrink]');
      const img = box.querySelector('[data-shrink-box] img');
      for (let i = 0; i < 30 && box.getBoundingClientRect().top < limit; i++) {
        if (shrink) shrink.style.fontSize = (parseFloat(getComputedStyle(shrink).fontSize) * 0.95) + 'px';
        if (img) img.style.height = (img.getBoundingClientRect().height * 0.95) + 'px';
      }
      if (box.getBoundingClientRect().top < limit) warn.push('tekst raakt logo');
      if (box.getBoundingClientRect().right > ad.right + 1) warn.push('tekst te breed');
    }
    for (const im of document.images) if (!im.complete || !im.naturalWidth) warn.push('beeld laadt niet: ' + im.src.slice(0, 80));
    return warn;
  });
}

async function shot(page, html, file, w, h) {
  await page.setViewportSize({ width: w, height: h });
  await page.setContent(html, { waitUntil: 'networkidle', timeout: 60000 });
  await page.evaluate(() => document.fonts.ready);
  const warn = await fit(page);
  fs.mkdirSync(path.dirname(file), { recursive: true });
  await page.locator('#ad').screenshot({ path: file, type: 'jpeg', quality: 86 });
  return warn;
}

(async () => {
  let sites = JSON.parse(fs.readFileSync(path.join(__dirname, 'data/sites.json'), 'utf8'));
  if (golfFilter) sites = sites.filter((s) => String(s.golf) === golfFilter);
  if (siteFilter) sites = sites.filter((s) => siteFilter.split(',').includes(s.domein));
  const mfPath = path.join(OUT, 'manifest.json');
  const prevManifest = fs.existsSync(mfPath) ? JSON.parse(fs.readFileSync(mfPath, 'utf8')) : [];
  const browser = await chromium.launch();
  const manifest = [];
  const queue = [...sites];
  const worker = async () => {
    const ctx = await browser.newContext({ deviceScaleFactor: 2 });
    const page = await ctx.newPage();
    while (queue.length) {
      const r = queue.shift();
      const s = {
        ...r,
        naam: r.site.replace(/^Heel /, '').replace(/ Werkt$/, ''),
        ink: C.ink(r.kleur),
        foto: r.fotos[0].startsWith('assets/') ? dataUri(r.fotos[0]) : r.fotos[0],
        hnwLogo: HNW,
        bedrijven: (r.bedrijven || []).filter((c) => !EXCLUDE.some((x) => c.url.includes(x))),
      };
      const dir = path.join(OUT, `golf-${r.golf}`, r.domein);
      // Met --alleen-b blijven de andere beelden van een eerdere run staan.
      const before = onlyB ? (prevManifest.find((m) => m.domein === r.domein) || {}).files || {} : {};
      const files = { ...before }; const warnings = [];
      const add = async (key, html, w, h) => {
        const f = path.join(dir, key + '.jpg');
        const wn = await shot(page, html, f, w, h);
        files[key] = path.relative(OUT, f);
        wn.forEach((x) => warnings.push(`${key}: ${x}`));
      };
      try {
        if (!onlyB) {
        for (const k of ['lokaal', 'gratis', 'geenfee']) await add(`feed-${k}`, C.concept(s, k), 540, 675);
        await add('story-lokaal', C.concept(s, 'lokaal', true), 540, 960);
        await add('feed-platform', C.platform(s), 540, 675);
        await add('story-platform', C.platform(s, true), 540, 960);
        const A = C.carouselA(s);
        for (let i = 0; i < A.length; i++) await add(`carrousel-a-${i + 1}`, A[i], 540, 540);
        }
        {
          const B = C.carouselB(s);
          for (let i = 0; i < B.length; i++) await add(`carrousel-b-${i + 1}`, B[i], 540, 540);
        }
      } catch (e) { warnings.push('fout: ' + e.message.slice(0, 120)); }
      manifest.push({ domein: r.domein, site: r.site, golf: Number(r.golf), files, copy: C.copy(s), warnings });
      process.stdout.write(`${r.domein} ${Object.keys(files).length} beelden${warnings.length ? ' ⚠ ' + warnings.join('; ') : ''}\n`);
    }
    await ctx.close();
  };
  await Promise.all(Array.from({ length: 4 }, worker));
  await browser.close();
  const mf = path.join(OUT, 'manifest.json');
  const prev = fs.existsSync(mf) ? JSON.parse(fs.readFileSync(mf, 'utf8')) : [];
  const merged = Object.values(Object.fromEntries([...prev, ...manifest].map((m) => [m.domein, m])));
  fs.writeFileSync(mf, JSON.stringify(merged, null, 1));
})();
