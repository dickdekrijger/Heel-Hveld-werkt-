# Heel NL Werkt (heelnlwerkt.nl)

De landelijke site van het nationale initiatief Heel NL Werkt. Geen eigen vacaturebank: een kaart van
Nederland met doorlinks naar de lokale vacaturebanken (heel[gemeente]werkt.nl), een zoekfunctie en een
lijst van A tot Z. Plus pagina's voor werkgevers, gemeenten en een blog.

Het draait als één Cloudflare Worker:

- de pagina's, foto's en lettertypes worden bij het bouwen in de Worker meegebundeld;
- `POST /api/form` bewaart formulieren (nieuwsbrief, werkgever, kennismaking, stem, feedback) in D1;
- `GET /api/stats` geeft per vacaturebank het aantal bedrijven en vacatures;
- een cron (elke 5 minuten, 20 sites per keer) ververst die aantallen door de pagina's
  `/bedrijven` en `/vacatures` van de lokale sites te lezen.

## Werken aan de site

```bash
npm install
npm test      # bouwt de site en draait de tests
npm run dev   # lokaal bekijken op http://localhost:8787
```

- Pagina's staan in `src/pages/`, met bovenaan een `<!--meta {...} -->`-regel (titel, pad, scripts).
- Gedeelde stukken staan in `src/partials/`, de stijl in `src/assets/css/site.css`.
- Gemeenten staan in `src/data-gemeenten.json`: `[naam, korte naam, x, y, regio, domein of null]`.
  Een gemeente met een domein is actief en klikbaar op de kaart. Bij een nieuwe gemeente ook de vorm in
  `src/partials/kaart-svg.html` omzetten van `<path class="off …">` naar een `<a class="g …">`-link.
- `src/data-stats.json` bevat de aantallen op het moment van bouwen. Op de site worden ze direct
  overschreven door de actuele cijfers uit `/api/stats`.

## Live zetten

```bash
npm run deploy
```

De Worker gebruikt D1-database `heel-nl-werkt` (schema in `schema.sql`). De bundel moet gezipt onder de
3 MB blijven (gratis abonnement); maak nieuwe foto's daarom maximaal 1200 px breed.

## Inzendingen bekijken

```bash
npx wrangler d1 execute heel-nl-werkt --remote --command "SELECT id, type, email, gemeente, created_at FROM submissions ORDER BY id DESC LIMIT 50"
```
