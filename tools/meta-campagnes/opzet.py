import json, csv, re, unicodedata, sys, collections
S = sys.argv[1]; OUT = sys.argv[2]
b = json.load(open(f'{S}/sites-beheer.json'))
gem = {g['domain']: g for g in json.load(open(f'{S}/live.json'))}
pop = {r['RegioS']: r['TotaleBevolking_1'] for r in json.load(open(f'{S}/pop.json'))['value']}
reg = {r['Key']: r['Title'] for r in json.load(open(f'{S}/regio.json'))['value']}
n = lambda s: re.sub(r'[^a-z]', '', unicodedata.normalize('NFKD', s.replace(' (gemeente)', '')).lower())
byname = {}
for k, t in reg.items():
    if pop.get(k): byname.setdefault(n(t), int(pop[k]))
rows = []
for r in b:
    naam, dom, gemeente, sjabloon, bed = r[0], r[1], r[2], r[3], int(r[4].replace('.', ''))
    g = gem.get(dom, {})
    rows.append(dict(naam=naam, dom=dom, gemeente=gemeente, bed=bed, regio=g.get('region', ''), inw=byname.get(n(gemeente), ''),
                     listed=g.get('c', ''), vac=g.get('v', ''), short=naam.replace('Heel ', '').replace(' Werkt', '')))
rows.sort(key=lambda x: -x['bed'])
def budget(bed):
    return 10.0 if bed >= 4000 else 5.0 if bed >= 1000 else 3.0 if bed >= 500 else 2.0 if bed >= 300 else 1.5 if bed >= 185 else 1.0
out = []
for i, x in enumerate(rows, 1):
    sel = True
    golf = 1 if i <= 50 else 2 if i <= 100 else 3 if i <= 150 else 4 if i <= 200 else 5
    slug = re.sub(r'[^a-z0-9]', '', unicodedata.normalize('NFKD', x['short']).lower())
    out.append({
        'rang': i, 'site': x['naam'], 'domein': x['dom'], 'gemeente': x['gemeente'], 'regio': x['regio'],
        'bedrijven_in_beheer': x['bed'], 'bedrijven_zichtbaar': x['listed'], 'vacatures': x['vac'], 'inwoners_cbs_2025': x['inw'],
        'meta_campagne': 'ja',
        'golf': golf, 'dagbudget_eur': f"{budget(x['bed']):.2f}" if sel else '0.00',
        'advertentieset': f"HNW | Golf {golf} | {x['short']} | werkgevers" if sel else '',
        'url': f"https://{x['dom']}/werkgevers/registreren?utm_source=meta&utm_medium=paid_social&utm_campaign=hnw_golf{golf}_werkgevers&utm_content={slug}" if sel else '',
    })
with open(OUT, 'w', newline='', encoding='utf-8') as f:
    w = csv.DictWriter(f, fieldnames=list(out[0]), delimiter=';', lineterminator='\n'); w.writeheader(); w.writerows(out)
k = collections.defaultdict(collections.Counter)
for o in out:
    if o['golf']:
        c = k[o['golf']]; c['sites'] += 1; c['dag'] += float(o['dagbudget_eur']); c['bed'] += o['bedrijven_in_beheer']
for g in sorted(k): print(g, dict(k[g]), 'per28', round(k[g]['dag'] * 28))
print('totaal', round(sum(c['dag'] for c in k.values()) * 28))
print(collections.Counter(o['dagbudget_eur'] for o in out if o['golf']))
print([ (o['site'], o['bedrijven_in_beheer']) for o in out[:12]])
print('rest', sum(o['bedrijven_in_beheer'] for o in out[200:]), len(out) - 200)
