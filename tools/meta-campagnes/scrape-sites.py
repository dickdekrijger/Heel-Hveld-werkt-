"""Haalt per site de branding en deelnemende werkgevers op van de publieke homepage.

Gebruik: python3 scrape-sites.py ../../docs/campagnes/meta-opzet-alle-sites.csv data/sites.json
"""
import csv, json, re, sys, html, urllib.request, concurrent.futures as cf

src, out = sys.argv[1], sys.argv[2]
rows = [r for r in csv.DictReader(open(src, encoding='utf-8'), delimiter=';') if r['meta_campagne'] == 'ja']

def get(url):
    req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0 (campagne-generator)'})
    return urllib.request.urlopen(req, timeout=30).read().decode('utf-8', 'replace')

def pdok(gemeente):
    q = urllib.parse.quote(gemeente)
    u = f'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free?q={q}&fq=type:gemeente&rows=1&fl=gemeentenaam,centroide_ll'
    try:
        d = json.loads(get(u))['response']['docs']
        if d:
            lon, lat = re.findall(r'[-\d.]+', d[0]['centroide_ll'])
            return {'lat': float(lat), 'lng': float(lon), 'pdok_naam': d[0]['gemeentenaam']}
    except Exception as e:
        return {'error': str(e)}
    return {}

def site(r):
    dom = r['domein']; base = f'https://{dom}'
    d = dict(r)
    try:
        h = get(base)
    except Exception as e:
        d['error'] = str(e); return d
    m = re.search(r'brand-600:\s*(#[0-9a-fA-F]{6})', h)
    d['kleur'] = m.group(1).lower() if m else '#d20929'
    slug = dom.replace('.nl', '')
    logo = re.search(rf'https://{re.escape(dom)}/storage/sites/{re.escape(slug)}-logo\.png', h)
    d['logo'] = logo.group(0) if logo else ''
    if not d['logo']:
        imgs = re.findall(r'<img[^>]+src="([^"]+)"[^>]*alt="Heel[^"]*Werkt', h)
        d['logo'] = imgs[0] if imgs else ''
    fotos = re.findall(r"url\('(https://[^']+/storage/sites/[^']+\.(?:jpe?g|png|webp))'\)", h)
    d['fotos'] = list(dict.fromkeys(fotos))
    gem = re.findall(r'(https://[^"\']+/storage/sites/partners/[^"\']+)', h)
    d['gemeentelogo'] = next((g for g in gem if 'mustang' not in g and 'bhg' not in g), '')
    cos = []
    for m in re.finditer(r'<a[^>]+href="(https://[^"]+/bedrijven/[^"]+)"[^>]*>(.*?)</a>', h, re.S):
        img = re.search(r'src="([^"]+)"', m.group(2)); alt = re.search(r'alt="([^"]*)"', m.group(2))
        if img and alt and '/storage/logos/' in img.group(1):
            cos.append({'naam': html.unescape(alt.group(1)), 'logo': img.group(1), 'url': m.group(1)})
    seen = set(); d['bedrijven'] = [c for c in cos if not (c['url'] in seen or seen.add(c['url']))]
    d.update(pdok(r['gemeente']))
    return d

# Handmatige correcties: dubbele namen, opgeheven gemeenten, sites zonder headerfoto.
OVERRIDES = {
    'heelbergennoordhollandwerkt.nl': {'lat': 52.6632, 'lng': 4.6614, 'pdok_naam': 'Bergen (NH)'},
    'heelbergenlimburgwerkt.nl': {'lat': 51.5919, 'lng': 6.0894, 'pdok_naam': 'Bergen (L)'},
    'heelboxmeerwerkt.nl': {'lat': 51.6484, 'lng': 5.9376, 'pdok_naam': 'Boxmeer (woonplaats)'},
    'heelhardinxveldwerkt.nl': {'fotos': ['assets/foto-hardinxveld.jpg']},
}

with cf.ThreadPoolExecutor(8) as ex:
    res = list(ex.map(site, rows))
for r in res:
    r.update(OVERRIDES.get(r['domein'], {}))
json.dump(res, open(out, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(len(res), 'sites;', sum(1 for r in res if r.get('error')), 'fouten')
