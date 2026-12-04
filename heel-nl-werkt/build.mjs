// Bouwt de statische site van Heel NL Werkt naar dist/.
// Elke pagina in src/pages begint met <!--meta {...} --> (titel, beschrijving, pad, menu-item, scripts).
import { readFileSync, writeFileSync, mkdirSync, rmSync, readdirSync, cpSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname(fileURLToPath(import.meta.url));
const src = join(root, 'src');
const dist = join(root, 'dist');
export const SITE_URL = 'https://heelnlwerkt.nl';

const read = (p) => readFileSync(join(src, p), 'utf8');

export function loadStats() {
  return JSON.parse(read('data-stats.json'));
}

// Elke gemeente met, als bekend, het aantal bedrijven (c) en vacatures (v) op haar vacaturebank.
export function loadMunicipalities() {
  const stats = loadStats().per_domein;
  return JSON.parse(read('data-gemeenten.json')).map(([name, short, x, y, region, domain]) => {
    const g = { name, short, x, y, region, domain };
    if (domain && stats[domain]) [g.c, g.v] = stats[domain];
    return g;
  });
}

const nl = (n) => n.toLocaleString('nl-NL');

function nav(active) {
  const items = [
    ['kaart', '/kaart/', 'Kaart van gemeenten'],
    ['werkgevers', '/werkgevers/', 'Voor werkgevers'],
    ['gemeenten', '/gemeenten/', 'Voor gemeenten'],
    ['blog', '/blog/', 'Blog'],
    ['over', '/#over', 'Over ons'],
  ];
  return items.map(([key, href, label]) => `<a href="${href}"${key === active ? ' aria-current="page"' : ''}>${label}</a>`).join('\n      ');
}

function layout(meta, body, partials) {
  const scripts = ['site.js', ...(meta.scripts || [])].map((s) => `<script src="/assets/js/${s}" defer></script>`).join('\n');
  return `<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${meta.title}</title>
<meta name="description" content="${meta.description}">
${meta.noindex ? '<meta name="robots" content="noindex">' : `<link rel="canonical" href="${SITE_URL}${meta.path}">`}
<meta property="og:title" content="${meta.title}">
<meta property="og:description" content="${meta.description}">
<meta property="og:url" content="${SITE_URL}${meta.path}">
<meta property="og:image" content="${SITE_URL}/assets/img/${meta.image || 'hnw-fiets.jpg'}">
<meta property="og:locale" content="nl_NL">
<link rel="icon" href="/assets/img/hnw-logo.png">
<link rel="preload" href="/assets/fonts/source-sans-3-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/site.css">
${scripts}
</head>
<body>
<a class="sr-only" href="#inhoud">Naar de inhoud</a>
${partials.header.replace('{{nav}}', nav(meta.nav))}
<main id="inhoud">
${body}
</main>
${partials.footer.replace('{{year}}', String(new Date().getFullYear()))}
</body>
</html>
`;
}

export function build() {
  rmSync(dist, { recursive: true, force: true });
  mkdirSync(dist, { recursive: true });
  const partials = { header: read('partials/header.html'), footer: read('partials/footer.html'), kaart: read('partials/kaart-svg.html') };
  const municipalities = loadMunicipalities();
  const active = municipalities.filter((m) => m.domain).length;
  const companies = municipalities.reduce((t, m) => t + (m.c || 0), 0);
  const vacancies = municipalities.reduce((t, m) => t + (m.v || 0), 0);
  const pages = [];
  for (const file of readdirSync(join(src, 'pages')).filter((f) => f.endsWith('.html'))) {
    const raw = read(join('pages', file));
    const match = raw.match(/^<!--meta (\{.*?\}) -->\n/s);
    if (!match) throw new Error(`Geen meta in ${file}`);
    const meta = JSON.parse(match[1]);
    const body = raw.slice(match[0].length).replaceAll('{{kaart-svg}}', partials.kaart);
    const html = layout(meta, body, partials)
      .replaceAll('{{aantal-actief}}', String(active))
      .replaceAll('{{aantal-niet}}', String(municipalities.length - active))
      .replaceAll('{{aantal-bedrijven}}', nl(companies))
      .replaceAll('{{aantal-vacatures}}', nl(vacancies));
    if (/\{\{[a-z-]+\}\}/.test(html)) throw new Error(`Onvervangen placeholder in ${file}`);
    const out = meta.path.endsWith('.html') ? join(dist, meta.path) : join(dist, meta.path, 'index.html');
    mkdirSync(dirname(out), { recursive: true });
    writeFileSync(out, html);
    if (!meta.noindex) pages.push(meta.path);
  }
  cpSync(join(src, 'assets'), join(dist, 'assets'), { recursive: true });
  const fonts = join(root, 'node_modules/@fontsource');
  mkdirSync(join(dist, 'assets/fonts'), { recursive: true });
  for (const [pkg, files] of [['source-sans-3', ['400', '600', '700']], ['source-serif-4', ['600', '700']]]) {
    for (const w of files) {
      const name = `${pkg}-latin-${w}-normal.woff2`;
      const from = join(fonts, pkg, 'files', name);
      if (!existsSync(from)) throw new Error(`Lettertype ontbreekt: ${name}. Draai eerst npm install.`);
      cpSync(from, join(dist, 'assets/fonts', name));
    }
  }
  writeFileSync(join(dist, 'assets/js/gemeenten.js'), `window.HNW_GEMEENTEN=${JSON.stringify(municipalities)};\n`);
  writeFileSync(join(dist, 'sitemap.xml'), `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${pages.sort().map((p) => `  <url><loc>${SITE_URL}${p}</loc></url>`).join('\n')}\n</urlset>\n`);
  writeFileSync(join(dist, 'robots.txt'), `User-agent: *\nAllow: /\nSitemap: ${SITE_URL}/sitemap.xml\n`);
  writeAssetModule();
  return { pages, active, total: municipalities.length, companies, vacancies };
}

// Alle bestanden uit dist worden als module in de Worker meegebundeld (tekst als Text, de rest als Data).
// Zo is er geen aparte upload van statische bestanden nodig.
function writeAssetModule() {
  const files = [];
  const walk = (dir) => {
    for (const entry of readdirSync(dir, { withFileTypes: true })) {
      const full = join(dir, entry.name);
      if (entry.isDirectory()) walk(full);
      else files.push(full.slice(dist.length).replaceAll('\\', '/'));
    }
  };
  walk(dist);
  files.sort();
  const out = join(root, '.build');
  rmSync(out, { recursive: true, force: true });
  mkdirSync(out, { recursive: true });
  // Gewone .js-bestanden ziet de bundler als code; die laden we via een .txt-kopie als tekst.
  const lines = files.map((f, i) => {
    if (!f.endsWith('.js')) return `import f${i} from '../dist${f}';`;
    const copy = join(out, 'text', f + '.txt');
    mkdirSync(dirname(copy), { recursive: true });
    cpSync(join(dist, f), copy);
    return `import f${i} from './text${f}.txt';`;
  });
  lines.push(`export default {\n${files.map((f, i) => `  ${JSON.stringify(f)}: f${i},`).join('\n')}\n};`);
  writeFileSync(join(out, 'assets.js'), lines.join('\n') + '\n');
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const r = build();
  console.log(`Gebouwd: ${r.pages.length} pagina's, ${r.active} van ${r.total} gemeenten actief.`);
}
