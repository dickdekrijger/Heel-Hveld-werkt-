# Campagneplan Meta: elke Heel … Werkt-site sneller gevuld

*Versie 12 december 2026 · status: concept, nog niets live gezet*

## Opzet voor alle sites (besluit 12 december 2026)

Dit gaat voor alles hieronder. De oudere delen van dit plan (golven op
vacatures, spoor voor werkzoekenden) zijn vervangen.

**Welke sites:** in /beheer staan **328 sites** met samen **127.331 bedrijven**
(vooral geïmporteerd, ruim 126.000 nog niet geverifieerd). Dat aantal per site
is de markt voor de onboarding, dus daarop selecteren we, niet op inwoners of
vacatures.

| Selectie | Aandeel van alle bedrijven | Kleinste site in de selectie |
|----------|---------------------------|------------------------------|
| Top 50 | 49% | 575 bedrijven |
| Top 100 | 67% | 354 |
| Top 200 | 88% | 185 |
| **Alle 328 (besluit 13 december)** | **100%** | **0** |

**Besluit: alle sites krijgen een campagne.** De 128 kleinste sites (samen
15.730 bedrijven, 12%) komen in golf 5, met het minimum van € 1 per dag. Houd
daar de frequentie in de gaten: bij een kleine gemeente ziet na een paar dagen
vaak steeds dezelfde groep de advertentie. Stijgt de frequentie boven 3 per
week, zet de advertentieset dan stil en laat de uitnodigingsmail het werk doen.

**Golven:** 5 golven, de grootste sites eerst. Golf 1 heeft al de helft van
alle bedrijven.

| Golf | Sites (rang) | Bedrijven | Per dag | Per 4 weken |
|------|--------------|-----------|---------|-------------|
| 1 | 1 – 50 | 62.928 | € 196,00 | € 5.488 |
| 2 | 51 – 100 | 22.116 | € 109,00 | € 3.052 |
| 3 | 101 – 150 | 15.325 | € 89,50 | € 2.506 |
| 4 | 151 – 200 | 11.232 | € 75,00 | € 2.100 |
| 5 | 201 – 328 | 15.730 | € 128,00 | € 3.584 |
| **Totaal** | **328** | **127.331** | | **€ 16.730** |

**Dagbudget per site, naar aantal bedrijven:** tot 185 € 1 · 185 – 299 € 1,50 · 300 – 499 € 2
· 500 – 999 € 3 · 1.000 – 3.999 € 5 · vanaf 4.000 € 10 (Amsterdam,
Rotterdam).

De volledige lijst staat in [`meta-opzet-alle-sites.csv`](meta-opzet-alle-sites.csv):
per site rang, bedrijven in het beheer, zichtbare bedrijven, vacatures,
inwoners, golf, dagbudget, naam van de advertentieset en link met UTM-codes.

**Alle campagnes staan klaar (13 december 2026).** Met `tools/meta-campagnes`
zijn voor alle 328 sites de advertenties gemaakt: 5.248 beelden en 1.968
advertenties in 5 campagnes (een per golf) en 328 advertentiesets (een per site).
Per site: lokaal, gratis, geen fee en platform (feed 4:5, lokaal en platform ook
als story 9:16), carrousel A en carrousel B. Bij minder dan 3 deelnemende
werkgevers worden de lege plekken in carrousel B een kaart "Jouw bedrijf hier?";
zonder deelnemers begint hij met "Wie wordt de eerste werkgever uit {Gemeente}?". Het overzicht per advertentie staat in
[`meta-campagnes-alle-sites.csv`](meta-campagnes-alle-sites.csv); de structuur voor de API in
`tools/meta-campagnes/data/campagnes.json`. Alles wordt aangemaakt op
**gepauzeerd** zodra de pagina Heel NL Werkt en het advertentieaccount er zijn.
Locatie per site: het midden van de gemeente (PDOK) met een straal van 5 km
(< 30.000 inwoners), 7 km (< 80.000), 10 km (< 200.000) of 15 km **[aanname]**.

**Branding van de advertenties:** zoals de lokale sites. Het schildlogo en de
huiskleur van de gemeente (veld merkkleur in het beheer), Plus Jakarta Sans en
de headerfoto van de site, 55% donker. Heel NL Werkt is de afzender
(paginanaam, "Een initiatief van Heel NL Werkt"). Lichte huiskleuren, zoals
Teylingen (#d7cb00), krijgen donkere tekst op de knop.

**Tweede variant: Heel {Gemeente} Werkt centraal.** Kop "Heel {Gemeente}
Werkt", met "Nieuw in {Gemeente}" en "Het nieuwe werkplatform binnen de
gemeente {Gemeente}". Daaronder het blok "Samen aan de slag" met het logo van
de gemeente ("De gemeente & haar ondernemers") en het logo van Heel NL Werkt
("Nationaal initiatief"), zoals op de lokale sites. Gebruik deze variant alleen
bij gemeenten die schriftelijk hebben ingestemd met hun logo in advertenties.
Zonder toestemming gebruik je dezelfde opmaak met alleen het logo van Heel NL
Werkt. Test de variant in golf 1 tegen de drie werkgeversconcepten.

**Carrousels (5 kaarten, 1:1), in de lijn van de eerdere advertenties van Heel
Hardinxveld Werkt (sep – nov 2026):**
- *A. Waarom meedoen:* 1 "Ontdek het werkplatform van {Gemeente}" (huiskleur),
  2 "Personeel nodig? Kijk eens om de hoek" (stadsfoto), 3 "Je bedrijfspagina
  staat misschien al klaar" (wit), 4 "Wat je krijgt" (huiskleur, met vinkjes),
  5 logo met "Doe mee met je eigen werkplatform", pakketprijs en "Samen aan de
  slag".
- *B. Welkom-reeks (alle sites):* 1 "Deze bedrijven uit {Gemeente} doen al mee", 2 – 4
  "Welkom, {bedrijf}!" met de stadsfoto en het logo van het bedrijf, 5
  "Werkgever in {Gemeente}? Doe ook mee". De logo's komen van de homepage van
  de site (deelnemende werkgevers), dus per gemeente automatisch te vullen.
  Carrousel A toont ze ook op kaart 3 ("Deze werkgevers gingen je voor"). Alleen voor sites met minstens 5 deelnemende
  bedrijven die akkoord zijn met hun logo in een advertentie. Noem geen
  vacatures, anders valt de advertentie onder Werkgelegenheid.

**Gevonden bij het controleren:**
- Alle sites delen één Google Tag Manager-container (GTM-5P87RPF5). De
  Meta-pixel kan daar één keer in, voor alle sites tegelijk. Een cookiemelding
  is wel nodig.
- 10 domeinen op heelnlwerkt.nl/kaart werken niet (bijvoorbeeld
  heelleidenwerkt.nl, heelhelmondwerkt.nl, heelgoeswerkt.nl). Ze staan ook niet
  in het beheer. heelboxmeerwerkt.nl staat wel in het beheer, maar niet op de
  kaart.
- De homepage van Heel Amsterdam Werkt zegt "plaats gratis je vacature", de
  pakketpagina zegt "vanaf € 59 per maand". De advertenties beloven daarom
  alleen "stages altijd gratis" en "pakketten vanaf € 59".
- Het logo van Heel NL Werkt lijkt sterk op het Rijkswapen met lint. Laat
  beoordelen of dat als profielfoto in advertenties kan.
- Geen gemeentelogo's in advertenties zonder toestemming van die gemeente.
- Op heelamsterdamwerkt.nl staat bij Philipse & Co B.V. het logo van een ander
  bedrijf (IBS capital allies). Dat logo is daarom niet in de advertenties
  gebruikt. Het logo van Gain Automation is erg klein (58 × 66 pixels) en wordt
  wazig als je het groter maakt.
- De uitnodigingsmails in het beheer kunnen samen met Meta werken: wie een
  uitnodiging kreeg, ziet daarna de advertentie. Een lijst met e-mailadressen
  uploaden naar Meta mag alleen met een geldige grondslag onder de AVG. Laat
  dat eerst toetsen.

## Update: eerst alleen werkgevers

Besluit van 12 december 2026: we beginnen **alleen met het werkgeversspoor**.
Het spoor voor werkzoekenden komt later. Dit gaat voor de rest van dit plan.

- **Geen speciale advertentiecategorie Werkgelegenheid.** De advertenties
  verkopen een dienst aan ondernemers (je bedrijf aanmelden, gratis stages
  plaatsen, geen bemiddelingsfee). Ze bieden geen baan aan. Daarom gelden de
  beperkingen van die categorie niet, en kun je richten op de gemeente zelf
  (plaats met kleine straal of postcodes), op leeftijd (25 – 65+) en met
  doelgroepsuggesties (eigenaren van kleine bedrijven, beheerders van
  bedrijfspagina's).
- **De grens:** geen vacatures, functietitels, salaris, "solliciteer" of
  "we zoeken" in de advertentie, en de link gaat naar
  `/werkgevers/registreren`, niet naar de vacaturelijst. Zodra een advertentie
  wel een baan aanbiedt, hoort hij in de categorie Werkgelegenheid. Keurt Meta
  hem toch af of zet Meta hem in die categorie, dan passen we de categorie aan.
  We gaan dan niet sleutelen aan de tekst om er alsnog onderuit te komen.
- **Budget:** zie "Opzet voor alle sites" hierboven.
- **Facebook-pagina Heel NL Werkt** moet nog gemaakt worden.
- Het campagnebord met de instellingen, golf 1 en voorbeeldadvertenties
  (Heel Amsterdam Werkt) staat als ontwerp in Claude.

## In het kort

- **Wat:** voor alle **337 gemeentesites** op heelnlwerkt.nl/kaart een eigen
  advertentieset op Facebook en Instagram. Alle advertenties lopen via de pagina
  Heel NL Werkt, maar elke advertentie ziet eruit als de lokale site (naam,
  foto en toon van Heel Amsterdam Werkt) en linkt naar het eigen domein.
- **Waarom:** de sites zijn live, maar de meeste hebben nog maar **2 tot 4
  bedrijven** (288 sites met cijfers: 1.001 bedrijven, 6.758 vacatures). De
  onboarding gaat sneller als de lokale werkgevers de site kennen en de
  inwoners er al komen.
- **Hoe goedkoop:** we kopen bezoeken op een lage CPM, met het doel
  *Verkeer*, geoptimaliseerd op **landingspaginaweergaven**. In onze eigen
  accounts kost dat een CPM van **€ 2,58** en **€ 0,17 per bezoek** (eigen
  data Just.Lead, Meta, dec 2025 – nov 2026, 37 campagnes). Alleen bereik
  kopen is nog goedkoper (CPM € 1,10), maar dan komt er niemand op de site.
- **Hoe groot:** niet alles tegelijk. We werken in **4 golven van 4 weken**.
  Eén volledige ronde langs alle gemeenten kost ongeveer **€ 21.000**, oftewel
  zo'n € 3.600 tot € 7.700 per golf. Verwachting bij de benchmark: zo'n 8 miljoen
  vertoningen en ongeveer 100.000 bezoeken. Het budget is nog niet vastgesteld: dat
  besluit ligt bij jou (zie "Wat ik van je nodig heb").

## ⛔ Stopregel: eerst dit regelen

Het plan is klaar om op te zetten, maar deze vijf punten moeten eerst door
een mens geregeld of besloten worden:

1. **Meting ontbreekt.** Er staat geen Meta-pixel en geen cookiemelding op de
   sites (gecontroleerd in deze repo en op heelamsterdamwerkt.nl). Zonder pixel
   kan Meta niet op landingspaginaweergaven optimaliseren en valt het terug op
   linkklikken: meer toevallige klikken, minder echte bezoekers.
   *Nodig:* een cookiemelding plus pixel en Conversions API in deze Laravel-app,
   met de events `PageView`, `ViewContent` (vacature),
   `CompleteRegistration` (werkzoeker of werkgever geregistreerd) en `Lead`
   (sollicitatie). Dat kan ik in een volgende pull request bouwen.
2. **Advertentieaccount en pagina.** In de Meta-koppeling zie ik geen
   advertentieaccount voor Heel NL Werkt en geen pagina "Heel NL Werkt" (wel
   "Heel Hardinxveld Werkt"). Er moet een eigen account komen (bij voorkeur in
   de Business Manager van JUST LEAD) en de pagina moet aan dat account
   gekoppeld zijn.
3. **Categorie Werkgelegenheid.** Advertenties over banen vallen bij Meta
   waarschijnlijk onder de speciale advertentiecategorie *Werkgelegenheid*.
   Dan mag je niet sturen op leeftijd, geslacht of postcode, geldt er een
   minimale straal rond een plaats en zijn interesses beperkt. Behandel ook de
   werkgeversadvertenties zo, om afwijzingen te voorkomen. **Controleer in
   Advertentiebeheer wat er voor Nederland geldt** voordat je de structuur
   vastlegt; het gevolg is dat kleine gemeenten ook buurgemeenten bereiken. Dat
   vangen we op met de gemeentenaam groot in beeld en in de eerste regel.
4. **Budgetplafond.** Er is geen budget afgesproken. Kies een van de
   varianten hieronder.
5. **Prijsboodschap.** heelnlwerkt.nl zegt "vacatures vanaf € 59 per maand",
   heelamsterdamwerkt.nl zegt "plaats gratis je vacature". Kies wat we in de
   advertenties beloven. Tot die keuze gebruik ik alleen wat overal klopt:
   *stages, vrijwilligerswerk en werkervaringsplekken zijn altijd gratis*.

## Doel en meetpunten

| Spoor | Voor wie | Landingspagina | Wat we meten |
|-------|----------|----------------|--------------|
| **Werkzoekenden** | inwoners van de gemeente | homepage van de site | kosten per landingspaginaweergave, CTR, bekeken vacatures |
| **Werkgevers** | ondernemers in de gemeente | `/werkgevers/registreren` | kosten per bezoek, aantal nieuwe bedrijven per site |

Het echte doel is **onboarding: meer bedrijven per site**. Dat meten we in de
backoffice (/beheer): nieuwe bedrijven per site per week, vóór en tijdens de
golf. Alle links hebben UTM-codes
(`utm_source=meta&utm_medium=paid_social&utm_campaign=hnw_golf{n}_{spoor}&utm_content={gemeente}`),
zodat je per gemeente kunt zien waar een aanmelding vandaan komt.

Er is nog geen waarde per aangemeld bedrijf bekend, dus er is ook geen
break-even. **[aanname]** We sturen in de eerste golf op kosten per bezoek en
leggen dan de kosten per nieuw bedrijf vast als doel voor de volgende golven.

**Doelen voor de pilotgolf** (benchmarks zijn richting, geen norm):

| Meetpunt | Richtwaarde | Bron |
|----------|-------------|------|
| CPM | ≤ € 3,50 | eigen data Just.Lead, Meta verkeer: € 2,58 (mediaan € 3,41) |
| Kosten per landingspaginaweergave | ≤ € 0,25 | eigen data: € 0,17 |
| Link-CTR | ≥ 1,5% | eigen data verkeer: 1,99% |
| Frequentie per week | ≤ 3 | Campagneboek 13.6 |

De werkgeversadvertenties worden duurder: in werving en B2B zien we een CPM
van zo'n € 9,86 (eigen data, maar dat waren vooral leadcampagnes; Campagneboek
33.5). Reken daar op € 0,40 tot € 1,20 per bezoek.

## Structuur in Advertentiebeheer

Niet 337 campagnes, maar **2 campagnes per golf**, met een advertentieset per
gemeente:

```
HNW | Golf 1 | Werkzoekenden | Verkeer-LPV        (budget per advertentieset)
   ├─ HNW | West | Amsterdam | werkzoekenden     € 4,00 per dag
   ├─ HNW | West | Gorinchem | werkzoekenden     € 1,50 per dag
   └─ … (41 sets)
HNW | Golf 1 | Werkgevers | Verkeer-LPV
   ├─ HNW | West | Amsterdam | werkgevers        € 2,50 per dag
   └─ …
```

Keuzes en waarom:

- **Budget per advertentieset, niet per campagne.** Het Campagneboek raadt
  campagnebudget aan (13.2), maar dan geeft Meta bijna alles aan de grote
  steden en krijgen kleine gemeenten niets. Hier moet elke gemeente bereikt
  worden, dus vaste budgetten per gemeente.
- **Per gemeente een eigen advertentieset**, omdat de locatie en de link per
  gemeente anders zijn. Met € 1 per dag en € 0,17 per bezoek haalt een set
  ruim 40 bezoeken per week; dat is dicht bij de ~50 die Meta wil om uit de
  leerfase te komen.
- **Locatie:** de gemeente met de kleinste straal die Meta toestaat. Advantage+
  doelgroep aan, leeftijd 18-65+ (of wat de categorie toestaat).
- **Plaatsingen:** Advantage+ plaatsingen, **zonder Audience Network** (veel
  toevallige klikken; Campagneboek 13.5, les 4). Stories en Reels juist wel:
  daar is de CPC het laagst (€ 0,22 in eigen data).
- **Werkgevers:** zelfde gemeente, met doelgroepsuggesties als
  "kleinbedrijfseigenaren" en "beheerders van bedrijfspagina's", als de
  categorie Werkgelegenheid dat toestaat. Anders breed, met de boodschap die
  zelf selecteert ("Ondernemer in Gorinchem?").

### Budget per gemeente

Naar inwonertal (CBS, 2025):

| Klasse | Inwoners | Aantal | Werkzoekenden | Werkgevers | Per golf (28 dagen) |
|--------|----------|--------|---------------|------------|---------------------|
| S | < 30.000 | 147 | € 1,00 | € 1,00 | € 56 |
| M | 30.000 – 80.000 | 145 | € 1,50 | € 1,00 | € 70 |
| L | 80.000 – 200.000 | 38 | € 2,50 | € 1,50 | € 112 |
| XL | > 200.000 | 7 | € 4,00 | € 2,50 | € 182 |

Sites met minder dan 10 vacatures of zonder cijfers krijgen eerst alleen het
werkgeversspoor: werkzoekers naar een lege site sturen kost geld en levert een
slechte eerste indruk op.

### Golven

| Golf | Wanneer | Gemeenten | Wie | Per dag | Per 4 weken |
|------|---------|-----------|-----|---------|-------------|
| 1 (pilot) | jan 2027 | 41 | 40 sites met de meeste vacatures + Amsterdam (voorbeeld voor de creatie) | € 128 | € 3.600 |
| 2 | feb 2027 | 100 | volgende 100 op vacatures | € 275 | € 7.700 |
| 3 | mrt 2027 | 99 | volgende 99 | € 239 | € 6.700 |
| 4 | apr 2027 | 97 | rest, waarvan 82 eerst alleen werkgevers | € 115 | € 3.200 |

**Zuinige variant:** alle advertentiesets op € 1 per dag en golven van
2 weken. Dan kost een volledige ronde ongeveer **€ 8.300**. Minder bereik per
gemeente, en meer sets die niet uit de leerfase komen.

De oude lijst `meta-gemeenten.csv` is vervangen door [`meta-opzet-alle-sites.csv`](meta-opzet-alle-sites.csv): per
gemeente de golf, inwoners, bedrijven, vacatures, klasse, dagbudgetten, namen
van de advertentiesets en de links met UTM-codes. Die kun je gebruiken als basis
voor bulkimport in Advertentiebeheer.

## Creatie: in lijn met Heel Amsterdam Werkt

Elke advertentie komt van de pagina Heel NL Werkt, maar de inhoud is lokaal:

- **Beeld:** een herkenbare foto van de plaats, de rode merkkleur (#d20929),
  het logo en groot **"Heel {Gemeente} Werkt"**. Eén Canva-sjabloon, automatisch
  gevuld voor alle 337 gemeenten. Formaten 4:5 (feed) en 9:16 (stories en
  reels). Let op: de foto's op de sites zijn Creative Commons (CC BY-SA). Die
  mag je alleen met naamsvermelding gebruiken. Voor advertenties zijn eigen of
  gekochte foto's veiliger.
- **Toon:** je-vorm, kort, warm, lokaal. Woorden van de site gebruiken: *werk
  vinden, dicht bij huis*, *voor en door {Gemeente}*, *werk om de hoek*.
- **Per spoor 3 tot 4 echt verschillende concepten**, geen varianten van één
  tekst (Campagneboek 13.3). Meta kiest zelf de winnaar.

### Teksten werkzoekenden

| # | Invalshoek | Primaire tekst | Kop | Knop |
|---|-----------|----------------|-----|------|
| 1 | Dichtbij | Werk vinden, dicht bij huis. Alle banen, bijbanen, stages en vrijwilligerswerk uit {Gemeente} op één plek. | Heel {Gemeente} Werkt | Meer informatie |
| 2 | Reistijd | Elke dag 45 minuten naar je werk? Met werk in {Gemeente} win je zo 20 werkdagen per jaar terug. | Werk om de hoek in {Gemeente} | Meer informatie |
| 3 | Aanbod | {Vacatures} vacatures van bedrijven uit {Gemeente}. Solliciteer direct bij de werkgever, zonder tussenpartij. | Bekijk de vacatures | Meer informatie |
| 4 | Meedoen | Nog geen vaste baan zoeken? Op Heel {Gemeente} Werkt vind je ook stages, vrijwilligerswerk en werkervaringsplekken. | Iedereen doet mee | Meer informatie |

### Teksten werkgevers

| # | Invalshoek | Primaire tekst | Kop | Knop |
|---|-----------|----------------|-----|------|
| 1 | Lokaal talent | Ondernemer in {Gemeente}? Vind mensen die om de hoek wonen, op de vacaturebank van je eigen gemeente. | Plaats je vacature op Heel {Gemeente} Werkt | Aanmelden |
| 2 | Gratis start | Stages, vrijwilligerswerk en werkervaringsplekken plaats je altijd gratis op Heel {Gemeente} Werkt. | Gratis beginnen | Aanmelden |
| 3 | Geen fee | Geen bemiddelingsfee per aanname, gewoon rechtstreeks contact met kandidaten uit {Gemeente}. | Werven in je eigen gemeente | Aanmelden |
| 4 | Samen | {Bedrijven} bedrijven uit {Gemeente} doen al mee. Jij ook? | Doe mee met Heel {Gemeente} Werkt | Aanmelden |

Concept 4 werkgevers alleen gebruiken waar al minstens 5 bedrijven meedoen;
"2 bedrijven doen mee" werkt eerder tegen je.

## Planning

| Week | Wat | Wie |
|------|-----|-----|
| 51-52 | Pixel, CAPI en cookiemelding bouwen en testen (Event Match Quality ≥ 6) | ontwikkeling (Claude, pull request) |
| 51-52 | Advertentieaccount en pagina koppelen, categorie Werkgelegenheid checken | Dick |
| 52 | Canva-sjabloon maken en vullen voor golf 1 | content |
| 1 | Golf 1 live, na akkoord per stap | Dick |
| 3 | Tussenstand: CPM, kosten per bezoek, frequentie, eerste aanmeldingen | Claude, met akkoord |
| 5 | Evaluatie golf 1, doel per nieuw bedrijf vastleggen, golf 2 klaarzetten | samen |

Regels tijdens de golf (Campagneboek 13.6 en 30):

- De eerste 7 dagen niets aanpassen (leerfase).
- Budget per keer niet meer dan 20% wijzigen.
- Een advertentie pas uitzetten als die na flink budget duidelijk slechter
  is, niet na € 20.
- Frequentie boven 3 per week en de CTR daalt? Dan nieuwe concepten.
- Na golf 4 blijven alleen de gemeenten aan die per euro de meeste nieuwe
  bedrijven opleverden.

## Wat ik van je nodig heb

1. **Budget:** standaard (± € 21.000 voor alle gemeenten) of zuinig (± € 8.300)?
2. **Advertentieaccount en pagina Heel NL Werkt:** bestaan ze al? Zo ja, geef
   de koppeling aan de Meta-connector toegang.
3. **Prijsboodschap** voor werkgevers: gratis of vanaf € 59 per maand?
4. **Akkoord** om pixel, Conversions API en cookiemelding in deze app te
   bouwen (aparte pull request).

## Bronnen

- Sitelijst en cijfers: heelnlwerkt.nl/kaart (`assets/js/gemeenten.js`),
  opgehaald 12 december 2026. 337 actieve sites, 288 met cijfers.
- Inwoners: CBS StatLine, tabel 70072ned, 2025.
- Benchmarks: Campagneboek Just.Lead, hoofdstuk 13.5 en 33.5 (eigen data
  Meta, dec 2025 – nov 2026, 10 Nederlandse accounts, euro's).
- Stijl: heelamsterdamwerkt.nl, bekeken 12 december 2026.
