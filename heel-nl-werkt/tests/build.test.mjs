import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { build, loadMunicipalities } from '../build.mjs';

const result = build();
const page = (p) => readFileSync(new URL(`../dist${p}${p.endsWith('.html') ? '' : 'index.html'}`, import.meta.url), 'utf8');

test('alle pagina’s worden gebouwd zonder losse placeholders', () => {
  for (const p of ['/', '/kaart/', '/werkgevers/', '/gemeenten/', '/blog/', '/blog/waarom-werven-in-je-eigen-gemeente-beter-werkt/', '/404.html']) {
    const html = page(p);
    assert.ok(html.startsWith('<!doctype html>'), p);
    assert.doesNotMatch(html, /\{\{[a-z-]+\}\}/, p);
  }
  assert.ok(!result.pages.includes('/404.html'), '404 staat niet in de sitemap');
});

test('elke gemeente staat precies één keer op de kaart, actief als link', () => {
  const svg = page('/kaart/');
  for (const g of loadMunicipalities()) {
    const name = g.name.replace(/&/g, '&amp;').replace(/'/g, '&#x27;');
    const hits = svg.split(`data-naam="${name}"`).length - 1 || svg.split(`data-naam="${g.name.replace(/'/g, '&#39;')}"`).length - 1;
    assert.equal(hits, 1, g.name);
  }
  assert.match(svg, /<a href="https:\/\/heelechtsusterenwerkt\.nl" class="g/);
});

test('actieve gemeenten hebben een geldig domein', () => {
  for (const g of loadMunicipalities().filter((m) => m.domain)) assert.match(g.domain, /^heel[a-z0-9]+werkt\.nl$/, g.name);
  assert.ok(result.companies > 0 && result.vacancies > 0);
});

test('logo linkt naar home en gratis plekken staan prominent bij werkgevers', () => {
  assert.match(page('/'), /<a class="logo" href="\/">/);
  const w = page('/werkgevers/');
  assert.match(w, /Mensen uit de buurt\.<br>Die blijven\./);
  assert.match(w, /class="free-badge"/);
  assert.match(w, /class="free-band"/);
  assert.ok(existsSync(new URL('../dist/assets/js/gemeenten.js', import.meta.url)));
});
