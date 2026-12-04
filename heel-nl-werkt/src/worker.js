// Heel NL Werkt: statische site plus twee kleine API's.
// POST /api/form   bewaart formulieren in D1.
// GET  /api/stats  geeft per vacaturebank het aantal bedrijven en vacatures.
// De cron ververst die aantallen in stukjes, zodat elke run binnen de limieten blijft.
import gemeenten from './data-gemeenten.json';
import files from '../.build/assets.js';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const MAX_FIELD = 2000;
const BATCH = 20; // 2 verzoeken per site: blijft onder de limiet van 50 per run (gratis abonnement).

// Per type: verplichte velden en of een geldig e-mailadres nodig is.
export const FORMS = {
  nieuwsbrief: { required: ['email'], email: true },
  werkgever: { required: ['bedrijf', 'naam', 'email', 'gemeente'], email: true },
  kennismaking: { required: ['gemeente', 'naam', 'email'], email: true },
  stem: { required: ['gemeente'], email: false },
  feedback: { required: ['pagina', 'antwoord'], email: false },
};

const json = (body, status = 200, headers = {}) => new Response(JSON.stringify(body), {
  status,
  headers: { 'Content-Type': 'application/json; charset=utf-8', ...headers },
});

export function validate(input) {
  if (!input || typeof input !== 'object' || Array.isArray(input)) return { error: 'Ongeldige invoer.' };
  const form = FORMS[input.type];
  if (!form) return { error: 'Onbekend formulier.' };
  const data = {};
  for (const [key, raw] of Object.entries(input)) {
    if (key === 'type' || key === 'website') continue;
    const value = Array.isArray(raw) ? raw.map(String).join(', ') : String(raw ?? '');
    data[key] = value.trim().slice(0, MAX_FIELD);
  }
  const missing = form.required.find((k) => !data[k]);
  if (missing) return { error: 'Vul alle verplichte velden in.' };
  if (form.email && !EMAIL.test(data.email)) return { error: 'Dit e-mailadres klopt niet. Kijk je het even na?' };
  return { type: input.type, data };
}

async function handleForm(request, env) {
  let input;
  try {
    input = await request.json();
  } catch {
    return json({ error: 'Ongeldige invoer.' }, 400);
  }
  // Honeypot: bots vullen dit verborgen veld in. Doe alsof het gelukt is.
  if (input && input.website) return json({ ok: true });
  const result = validate(input);
  if (result.error) return json({ error: result.error }, 422);
  await env.DB.prepare('INSERT INTO submissions (type, email, gemeente, data) VALUES (?, ?, ?, ?)')
    .bind(result.type, result.data.email || null, result.data.gemeente || null, JSON.stringify(result.data))
    .run();
  return json({ ok: true });
}

async function handleStats(env) {
  const { results } = await env.DB.prepare('SELECT domain, companies, vacancies, checked_at FROM stats WHERE companies IS NOT NULL AND vacancies IS NOT NULL').all();
  const perDomein = {};
  let bijgewerkt = '';
  for (const r of results) {
    perDomein[r.domain] = [r.companies, r.vacancies];
    if (r.checked_at > bijgewerkt) bijgewerkt = r.checked_at;
  }
  return json({ bijgewerkt, per_domein: perDomein }, 200, { 'Cache-Control': 'public, max-age=600' });
}

// Haal "14 vacatures in de gemeente" en "3 bedrijven in het dorp" uit de pagina's van een lokale site.
export function parseCount(html, word) {
  const text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ');
  const m = text.match(new RegExp(`(\\d[\\d.]*)\\s+${word}\\s+in\\s+(de|het|ons|onze)\\s`, 'i'));
  return m ? Number(m[1].replace(/\./g, '')) : null;
}

async function fetchCount(domain, path, word) {
  try {
    const res = await fetch(`https://${domain}/${path}`, { headers: { 'User-Agent': 'HeelNLWerkt-kaart/1.0' }, cf: { cacheTtl: 900 } });
    if (!res.ok) return null;
    return parseCount(await res.text(), word);
  } catch {
    return null;
  }
}

export async function refreshStats(env) {
  const domains = gemeenten.map((g) => g[5]).filter(Boolean);
  const { results } = await env.DB.prepare('SELECT domain, checked_at FROM stats').all();
  const seen = new Map(results.map((r) => [r.domain, r.checked_at]));
  // Eerst de nooit gecontroleerde, daarna de oudste.
  const queue = domains.sort((a, b) => (seen.get(a) || '').localeCompare(seen.get(b) || '')).slice(0, BATCH);
  const now = new Date().toISOString();
  const rows = await Promise.all(queue.map(async (domain) => {
    const [companies, vacancies] = await Promise.all([
      fetchCount(domain, 'bedrijven', '(?:bedrijven|bedrijf)'),
      fetchCount(domain, 'vacatures', 'vacatures?'),
    ]);
    return { domain, companies, vacancies };
  }));
  // Mislukt een site even, dan houden we de vorige aantallen.
  await env.DB.batch(rows.map((r) => env.DB.prepare(
    `INSERT INTO stats (domain, companies, vacancies, checked_at) VALUES (?, ?, ?, ?)
     ON CONFLICT(domain) DO UPDATE SET companies = COALESCE(excluded.companies, stats.companies),
       vacancies = COALESCE(excluded.vacancies, stats.vacancies), checked_at = excluded.checked_at`,
  ).bind(r.domain, r.companies, r.vacancies, now)));
  return rows;
}

const TYPES = {
  html: 'text/html; charset=utf-8', css: 'text/css; charset=utf-8', js: 'text/javascript; charset=utf-8',
  xml: 'application/xml; charset=utf-8', txt: 'text/plain; charset=utf-8', svg: 'image/svg+xml',
  jpg: 'image/jpeg', png: 'image/png', woff2: 'font/woff2',
};
const SECURITY = {
  'X-Content-Type-Options': 'nosniff',
  'Referrer-Policy': 'strict-origin-when-cross-origin',
  'X-Frame-Options': 'SAMEORIGIN',
};

// Zoek het bestand bij een pad: /kaart en /kaart/ worden /kaart/index.html.
export function resolveAsset(pathname, table = files) {
  let p = decodeURIComponent(pathname);
  if (p.endsWith('/')) p += 'index.html';
  if (table[p] !== undefined) return { path: p, redirect: false };
  if (table[p + '/index.html'] !== undefined) return { path: p + '/', redirect: true };
  return null;
}

export function serveAsset(request, table = files) {
  const url = new URL(request.url);
  const found = resolveAsset(url.pathname, table);
  if (found && found.redirect) return Response.redirect(new URL(found.path + url.search, url).toString(), 301);
  const path = found ? found.path : '/404.html';
  const ext = path.split('.').pop();
  const longCache = path.startsWith('/assets/img/') || path.startsWith('/assets/fonts/');
  return new Response(request.method === 'HEAD' ? null : table[path], {
    status: found ? 200 : 404,
    headers: {
      'Content-Type': TYPES[ext] || 'application/octet-stream',
      'Cache-Control': longCache ? 'public, max-age=2592000' : 'public, max-age=300',
      ...SECURITY,
    },
  });
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.hostname === 'www.heelnlwerkt.nl') {
      url.hostname = 'heelnlwerkt.nl';
      return Response.redirect(url.toString(), 301);
    }
    if (url.pathname === '/api/form') {
      if (request.method !== 'POST') return json({ error: 'Alleen POST.' }, 405);
      return handleForm(request, env);
    }
    if (url.pathname === '/api/stats') return handleStats(env);
    if (request.method !== 'GET' && request.method !== 'HEAD') return json({ error: 'Niet toegestaan.' }, 405);
    return serveAsset(request);
  },
  async scheduled(event, env, ctx) {
    ctx.waitUntil(refreshStats(env));
  },
};
