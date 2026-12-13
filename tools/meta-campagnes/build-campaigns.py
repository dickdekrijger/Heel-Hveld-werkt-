"""Bouwt de volledige campagnestructuur voor Meta uit sites.json en output/manifest.json.

Schrijft:
- data/campagnes.json: alles wat nodig is om de campagnes via de API aan te maken (gepauzeerd).
- ../../docs/campagnes/meta-campagnes-alle-sites.csv: een regel per advertentie, leesbaar in Excel.

Gebruik: python3 build-campaigns.py
"""
import csv
import json
import os
import re
import unicodedata

HERE = os.path.dirname(os.path.abspath(__file__))
sites = {s['domein']: s for s in json.load(open(os.path.join(HERE, 'data/sites.json'), encoding='utf-8'))}
manifest = {m['domein']: m for m in json.load(open(os.path.join(HERE, 'output/manifest.json'), encoding='utf-8'))}


def slug(x):
    return re.sub(r'[^a-z0-9]', '', unicodedata.normalize('NFKD', x).lower())


def radius_km(inwoners):
    # [aanname] Straal rond het midden van de gemeente, naar inwonertal.
    try:
        n = int(inwoners)
    except (TypeError, ValueError):
        return 5
    return 5 if n < 30000 else 7 if n < 80000 else 10 if n < 200000 else 15


campaigns = {}
rows = []
for dom, s in sorted(sites.items(), key=lambda kv: int(kv[1]['rang'])):
    m = manifest.get(dom)
    if not m:
        continue
    golf = int(s['golf'])
    naam = s['site'].replace('Heel ', '').replace(' Werkt', '')
    camp = campaigns.setdefault(golf, {
        'name': f'HNW | Golf {golf} | Werkgevers | Verkeer',
        'objective': 'OUTCOME_TRAFFIC',
        'special_ad_categories': [],
        'status': 'PAUSED',
        'budget': 'per advertentieset',
        'adsets': [],
    })
    link = f'https://{dom}/werkgevers/registreren'
    adset = {
        'name': f'HNW | Golf {golf} | {naam} | werkgevers',
        'site': s['site'],
        'daily_budget_eur': float(s['dagbudget_eur']),
        'optimization_goal': 'LANDING_PAGE_VIEWS',
        'optimization_goal_zonder_pixel': 'LINK_CLICKS',
        'billing_event': 'IMPRESSIONS',
        'targeting': {
            'custom_locations': [{'latitude': s.get('lat'), 'longitude': s.get('lng'), 'radius': radius_km(s.get('inwoners_cbs_2025')), 'distance_unit': 'kilometer'}],
            'age_min': 25,
            'age_max': 65,
            'publisher_platforms': ['facebook', 'instagram'],
            'advantage_audience': True,
            'suggesties': 'eigenaren van kleine bedrijven, beheerders van bedrijfspagina\'s, interesse ondernemerschap en mkb',
        },
        'status': 'PAUSED',
        'ads': [],
    }
    c = m['copy']
    f = m['files']

    def ad(key, fmt, images, body, title, cards=None):
        utm = f'utm_source=meta&utm_medium=paid_social&utm_campaign=hnw_golf{golf}_werkgevers&utm_content={slug(naam)}_{key}'
        a = {'name': f'{naam} | {key}', 'format': fmt, 'images': images, 'body': body, 'title': title,
             'link': link, 'url_tags': utm, 'call_to_action': 'SIGN_UP', 'status': 'PAUSED'}
        if cards:
            a['cards'] = cards
        adset['ads'].append(a)
        rows.append({
            'golf': golf, 'campagne': camp['name'], 'advertentieset': adset['name'], 'dagbudget_eur': s['dagbudget_eur'],
            'locatie': f"{s.get('lat')}, {s.get('lng')} + {radius_km(s.get('inwoners_cbs_2025'))} km",
            'advertentie': a['name'], 'formaat': fmt, 'beelden': ' | '.join(images if isinstance(images, list) else images.values()),
            'primaire_tekst': body, 'kop': title, 'link': f'{link}?{utm}', 'knop': 'Aanmelden',
        })

    ad('lokaal', 'afbeelding (feed 4:5 + story 9:16)', {'feed': f['feed-lokaal'], 'story': f['story-lokaal']}, c['lokaal']['body'], c['lokaal']['title'])
    ad('gratis', 'afbeelding (feed 4:5)', {'feed': f['feed-gratis']}, c['gratis']['body'], c['gratis']['title'])
    ad('geenfee', 'afbeelding (feed 4:5)', {'feed': f['feed-geenfee']}, c['geenfee']['body'], c['geenfee']['title'])
    ad('platform', 'afbeelding (feed 4:5 + story 9:16)', {'feed': f['feed-platform'], 'story': f['story-platform']}, c['platform']['body'], c['platform']['title'])
    ad('carrousel-a', 'carrousel (5 kaarten 1:1)', [f[f'carrousel-a-{i}'] for i in range(1, 6)], c['carrouselA']['body'], 'Meld je bedrijf aan',
       [{'image': f[f'carrousel-a-{i}'], 'name': t} for i, t in enumerate(c['carrouselA']['cards'], 1)])
    if c.get('carrouselB') and 'carrousel-b-1' in f:
        ad('carrousel-b', 'carrousel (5 kaarten 1:1)', [f[f'carrousel-b-{i}'] for i in range(1, 6)], c['carrouselB']['body'], 'Doe ook mee',
           [{'image': f[f'carrousel-b-{i}'], 'name': t} for i, t in enumerate(c['carrouselB']['cards'], 1)])
    camp['adsets'].append(adset)

out = {'pagina': 'Heel NL Werkt (page_id nog in te vullen)', 'advertentieaccount': 'nog in te vullen', 'campagnes': [campaigns[g] for g in sorted(campaigns)]}
json.dump(out, open(os.path.join(HERE, 'data/campagnes.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
with open(os.path.join(HERE, '../../docs/campagnes/meta-campagnes-alle-sites.csv'), 'w', newline='', encoding='utf-8') as fh:
    w = csv.DictWriter(fh, fieldnames=list(rows[0]), delimiter=';', lineterminator='\n')
    w.writeheader()
    w.writerows(rows)

for camp in out['campagnes']:
    n_ads = sum(len(a['ads']) for a in camp['adsets'])
    budget = sum(a['daily_budget_eur'] for a in camp['adsets'])
    print(f"{camp['name']}: {len(camp['adsets'])} advertentiesets, {n_ads} advertenties, € {budget:.2f} per dag")
print('totaal advertenties', len(rows))
