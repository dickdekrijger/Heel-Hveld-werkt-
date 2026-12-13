# Meta-campagnes voor alle Heel … Werkt-sites

Met deze map maak je voor elke site de werkgeversadvertenties en de campagne-opzet
voor Meta (Facebook en Instagram). Het plan staat in
[`docs/campagnes/meta-plan.md`](../../docs/campagnes/meta-plan.md).

## Stappen

```bash
cd tools/meta-campagnes

# 1. Opzet: alle sites uit het beheer, gesorteerd op aantal bedrijven, met golf en dagbudget.
#    De lijst met sites (sites-beheer.json) komt uit /beheer/sites.
python3 opzet.py <map-met-sites-beheer.json> ../../docs/campagnes/meta-opzet-alle-sites.csv

# 2. Branding per site ophalen van de publieke homepage: huiskleur, logo, headerfoto,
#    gemeentelogo, deelnemende werkgevers. Ligging per gemeente uit PDOK.
python3 scrape-sites.py ../../docs/campagnes/meta-opzet-alle-sites.csv data/sites.json

# 3. Alle advertentiebeelden maken (JPEG, 1080 px breed) in output/golf-N/<domein>/.
node render.cjs                      # alle sites, ongeveer een kwartier
node render.cjs --golf 1             # alleen golf 1
node render.cjs --site heelamsterdamwerkt.nl,heelgorinchemwerkt.nl
node render.cjs --alleen-b --site …   # alleen carrousel B opnieuw

# 4. Campagnestructuur: data/campagnes.json (voor de API) en een overzicht per advertentie
#    in docs/campagnes/meta-campagnes-alle-sites.csv.
python3 build-campaigns.py
```

`output/` staat niet in git: de beelden maak je opnieuw met stap 3.

## Wat er per site gemaakt wordt

| Bestand | Formaat | Inhoud |
|---------|---------|--------|
| `feed-lokaal.jpg` | 4:5 | "Personeel uit {Gemeente}? Gewoon om de hoek." |
| `feed-gratis.jpg` | 4:5 | "Stages plaatsen? Altijd gratis." |
| `feed-geenfee.jpg` | 4:5 | "Geen bemiddelingsfee. Rechtstreeks contact." |
| `story-lokaal.jpg` | 9:16 | Story-versie van lokaal |
| `feed-platform.jpg` | 4:5 | Logo Heel {Gemeente} Werkt groot, "Samen aan de slag" |
| `story-platform.jpg` | 9:16 | Story-versie van platform |
| `carrousel-a-1..5.jpg` | 1:1 | Waarom meedoen, met logo's van deelnemende werkgevers |
| `carrousel-b-1..5.jpg` | 1:1 | Welkom-reeks; lege plekken worden "Jouw bedrijf hier?" |

## Regels in de sjablonen

- Huiskleur, logo en headerfoto komen van de site zelf. Lichte huiskleuren krijgen
  donkere tekst.
- Het gemeentelogo staat er alleen bij als het op de site als partner staat.
- Geen vacatures, functies, salaris of "solliciteer": de advertenties gaan over een
  dienst voor ondernemers, niet over banen (anders categorie Werkgelegenheid).
- Koppen worden automatisch kleiner als ze tegen het logo aan zouden lopen;
  `render.log` meldt wat niet past of niet laadt.
- Bedrijven met een fout logo op de site staan in `EXCLUDE` in `render.cjs`.
