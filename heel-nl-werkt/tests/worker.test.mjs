import { test } from 'node:test';
import assert from 'node:assert/strict';
import { register } from 'node:module';

// De Worker importeert JSON en bestanden zoals wrangler dat doet; in Node regelen we dat met een loader.
// Bestanden uit dist worden in wrangler als Text/Data geladen; hier doen we dat na.
register('data:text/javascript,' + encodeURIComponent(`
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
export async function load(url, ctx, next) {
  if (url.endsWith('.json')) return next(url, { ...ctx, importAttributes: { type: 'json' } });
  if (url.includes('/dist/') || url.endsWith('.js.txt')) {
    const buf = readFileSync(fileURLToPath(url));
    return { format: 'module', shortCircuit: true, source: 'export default ' + JSON.stringify(buf.toString('latin1')) + ';' };
  }
  return next(url, ctx);
}`));
const worker = await import('../src/worker.js');
const { validate, parseCount } = worker;

// Een nep-D1 die alleen bijhoudt wat er is opgeslagen.
function fakeDb() {
  const rows = [];
  return {
    rows,
    prepare: (sql) => ({ bind: (...args) => ({ run: async () => rows.push({ sql, args }) }) }),
  };
}
const post = (body) => new Request('https://heelnlwerkt.nl/api/form', { method: 'POST', body: JSON.stringify(body) });

test('validate keurt een geldige nieuwsbrief goed', () => {
  assert.deepEqual(validate({ type: 'nieuwsbrief', email: ' test@voorbeeld.nl ' }), { type: 'nieuwsbrief', data: { email: 'test@voorbeeld.nl' } });
});

test('validate weigert onbekende types, lege velden en foute e-mail', () => {
  assert.ok(validate({ type: 'iets' }).error);
  assert.ok(validate({ type: 'werkgever', bedrijf: 'Bakkerij Voorbeeld', naam: 'Sam', email: 'sam@voorbeeld.nl' }).error);
  assert.ok(validate({ type: 'nieuwsbrief', email: 'geen-mail' }).error);
  assert.ok(validate(null).error);
});

test('formulier wordt opgeslagen, honeypot niet', async () => {
  const DB = fakeDb();
  const ok = await worker.default.fetch(post({ type: 'stem', gemeente: 'Voorbeeldstad' }), { DB });
  assert.equal(ok.status, 200);
  assert.equal(DB.rows.length, 1);
  const bot = await worker.default.fetch(post({ type: 'stem', gemeente: 'X', website: 'spam' }), { DB });
  assert.equal(bot.status, 200);
  assert.equal(DB.rows.length, 1);
  const bad = await worker.default.fetch(post({ type: 'nieuwsbrief', email: 'nee' }), { DB });
  assert.equal(bad.status, 422);
  assert.match((await bad.json()).error, /e-mailadres/);
});

test('alleen POST op /api/form en www gaat naar het hoofddomein', async () => {
  const get = await worker.default.fetch(new Request('https://heelnlwerkt.nl/api/form'), {});
  assert.equal(get.status, 405);
  const www = await worker.default.fetch(new Request('https://www.heelnlwerkt.nl/kaart/'), {});
  assert.equal(www.status, 301);
  assert.equal(www.headers.get('Location'), 'https://heelnlwerkt.nl/kaart/');
});

test('parseCount leest aantallen van een lokale vacaturebank', () => {
  assert.equal(parseCount('<h1>14 vacatures in de gemeente</h1>', 'vacatures?'), 14);
  assert.equal(parseCount('<p>1.204 vacatures in de stad </p>', 'vacatures?'), 1204);
  assert.equal(parseCount('<span>1</span> bedrijf in het dorp', '(?:bedrijven|bedrijf)'), 1);
  assert.equal(parseCount('geen aantallen hier', 'vacatures?'), null);
});

test('pagina’s en bestanden worden geserveerd, onbekend geeft 404', async () => {
  const home = await worker.default.fetch(new Request('https://heelnlwerkt.nl/'), {});
  assert.equal(home.status, 200);
  assert.match(home.headers.get('Content-Type'), /text\/html/);
  const kaart = await worker.default.fetch(new Request('https://heelnlwerkt.nl/kaart'), {});
  assert.equal(kaart.status, 301);
  assert.equal(kaart.headers.get('Location'), 'https://heelnlwerkt.nl/kaart/');
  const foto = await worker.default.fetch(new Request('https://heelnlwerkt.nl/assets/img/hnw-logo.png'), {});
  assert.equal(foto.headers.get('Content-Type'), 'image/png');
  const weg = await worker.default.fetch(new Request('https://heelnlwerkt.nl/bestaat-niet/'), {});
  assert.equal(weg.status, 404);
  assert.match(await weg.text(), /Deze pagina bestaat niet/);
});

test('aantallen komen uit de database', async () => {
  const DB = { prepare: () => ({ all: async () => ({ results: [{ domain: 'heelvoorbeeldwerkt.nl', companies: 3, vacancies: 14, checked_at: '2026-01-01T00:00:00Z' }] }) }) };
  const res = await worker.default.fetch(new Request('https://heelnlwerkt.nl/api/stats'), { DB });
  assert.deepEqual(await res.json(), { bijgewerkt: '2026-01-01T00:00:00Z', per_domein: { 'heelvoorbeeldwerkt.nl': [3, 14] } });
});
