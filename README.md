# Heel Hardinxveld Werkt

Het vacatureplatform van en voor Hardinxveld-Giessendam, en via hetzelfde platform alle andere
"Heel … Werkt"-sites (één per gemeente, elk op een eigen domein). Een samenwerking van de
gemeente en MUSTANG B.V.

Dit is de herbouw van [heelhardinxveldwerkt.nl](https://heelhardinxveldwerkt.nl) op
**Laravel 13, Livewire 4, Filament 5 en Tailwind CSS 4**.

## Meerdere sites

Elke gemeente heeft een eigen site (tabel `sites`). Het domein van het verzoek bepaalt welke site
je ziet (`ResolveSite`); onbekende domeinen en `localhost` tonen de standaardsite
(`HHW_DEFAULT_DOMAIN`). Per site in te stellen via **Beheer → Sites**:

- domein, gemeente, provincie, soort plaats (dorp/stad/…), contactgegevens, inloopuren, GTM
- huisstijl: merkkleur (hele kleurschaal wordt afgeleid, bij lichte kleuren donkere knoptekst), logo, favicon, gemeentewapen, foto's
- teksten met standaardwaarden (`{gemeente}`, `{site}`, `{ons_plaats}` worden ingevuld)
- partners ("Wie staan erachter", footer en uitnodigingsmail)
- oude Jortt-handelsnaam

Bedrijven, vacatures, sollicitaties, alerts en meedoen-aanvragen horen bij een site; publieke
pagina's tonen alleen die van de eigen site.

## Functies

**Werkzoekenden**
- Vacatures zoeken met live filters: trefwoord, soort werk, uren per week en sector, met aantallen per filter
- **Werk op fietsafstand**: postcode invullen, kiezen tussen fietsen en lopen en een maximale reistijd. Postcodes worden opgezocht via de PDOK Locatieserver en lokaal bewaard.
- Kaartweergave (Leaflet en OpenStreetMap)
- Vacature-alerts zonder account (direct of wekelijks op vrijdagochtend), afmelden met één klik
- Solliciteren met of zonder account, cv-upload, deelknoppen (WhatsApp, Facebook, LinkedIn, e-mail, link kopiëren)
- Account: sollicitaties volgen, vacatures bewaren, bedrijven volgen, profiel en cv, opt-in voor de cv-database, account verwijderen
- Meedoen: aanvraag voor vrijwilligerswerk, een werkervaringsplek of een participatieplek, rechtstreeks naar de gemeente

**Werkgevers** (`/werkgevers`)
- Registratie met KvK-nummer en pakketkeuze (Klein, Middel, Groot, Op maat)
- Bedrijfspagina met logo, omschrijving en locatie
- Vacatures beheren: concept, publiceren, offline halen, voorbeeld bekijken, externe sollicitatielink
- Pakketlimieten worden afgedwongen. Stages en vrijwilligerswerk zijn altijd gratis.
- Sollicitaties beheren met statussen en een optionele mail naar de kandidaat
- Cv-database vanaf pakket Middel (alleen kandidaten die daar toestemming voor gaven)

**Beheer** (`/beheer`, Filament)
- **Dashboard**: omzet, betaald en openstaand, actieve vacatures, sollicitaties, werkzoekenden, bedrijven en grafieken
- **Bedrijven**: tabbladen Bedrijf / Account, facturatie & opvolging / Vacatures / Facturen / Logboek; acties Klant maken (onboarding), Pakket wijzigen, Naar andere site, Testmail, Mail sturen (uitnodiging), Voorbeeld
- **Opvolgbord**: kanban per site (Nieuw → Klaar voor update → Gemaild → Gebeld → Opvolgen → Akkoord → Klant / Geen interesse); slepen naar Klant start de onboarding
- **Vacatures**, **Sollicitaties** (met spamfilter), **Werkzoekenden** (incl. beheerdersrechten), **Vacature-alerts** (dubbele opt-in, voorbeeldmail)
- **Meedoen**: Aanvragen en Aangeboden plekken, met status en aantekeningen
- **Facturatie**: jaarfactuur bij klant worden (12 × maandprijs + 21% btw), prorata bij upgrade, nummering `JJJJMM-NNN`, PDF, mailen, crediteren, herinneringen, Jortt
- **Logboek**: wie deed wat, met de wijzigingen en vanaf welk apparaat
- **Sectoren** en **Sites**

## Lokaal starten

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Demo-accounts (alleen buiten productie geseed, wachtwoord `wachtwoord`):

| Rol | E-mail |
| --- | --- |
| Beheer (`/beheer`) | `beheer@heelhardinxveldwerkt.nl` |
| Werkgever (Den Dunnen Hoveniers) | `werkgever@example.com` |
| Werkzoekende | `werkzoekende@example.com` |

## Productie

- Database: MySQL of PostgreSQL (`DB_*` in `.env`)
- Mail: stel `MAIL_*` in. Notificaties en alerts gaan via de queue, dus draai `php artisan queue:work`.
- Scheduler (`* * * * * php artisan schedule:run`):
  - `alerts:weekly`: vrijdag 08:00, wekelijkse vacature-alerts
  - `vacancies:close-expired`: dagelijks, sluit verlopen vacatures
  - `invoices:remind`: werkdagen, betalingsherinneringen voor vervallen facturen
  - `jortt:invoices`: dagelijks, betaalstatus ophalen uit Jortt (`--tradenames` toont de handelsnamen)
- Jortt: zet `JORTT_CLIENT_ID`, `JORTT_CLIENT_SECRET` en `JORTT_TRADENAME_ID`. De endpoints volgen de publieke Jortt API v1; test ze eerst met een testadministratie.
- `php artisan storage:link` voor bedrijfslogo's. Cv's staan privé op de `local`-disk en zijn alleen via geautoriseerde downloads bereikbaar.
- In productie seedt `db:seed` alleen de sectoren.
- Migratie van het huidige platform: zie `tools/legacy-export/` (alleen-lezen export uit de oude backoffice) en
  `php artisan hhw:import <snapshot.json> --images`. De import bewaart de originele ID's, zet tijdens het inladen
  events uit (geen alertmails) en maakt werkgeversaccounts voor klanten; zij zetten hun wachtwoord via "Wachtwoord vergeten".
  De snapshot bevat persoonsgegevens: bewaar hem in `storage/app/private` (genegeerd door git), nooit in de repository.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

## Structuur

| Pad | Inhoud |
| --- | --- |
| `app/Enums` | Soort werk, pakketten (prijs, limiet, cv-database), statussen |
| `app/Livewire` | `VacancySearch` (filters, fietsafstand, kaart) en `VacancyAlertForm` |
| `app/Services/Geocoder.php` | PDOK-postcodelookup, afstand en reistijd |
| `app/Services/AlertDispatcher.php` | Directe en wekelijkse vacature-alerts |
| `app/Http/Controllers/{Employer,Account,Admin}` | Werkgeversportaal, account voor werkzoekenden, beheer |
| `app/Models/Site.php` | Site met huisstijl, teksten en partners |
| `app/Services/CompanyCrm.php` | Klant maken, pakket wijzigen, verhuizen, uitnodigen |
| `app/Services/InvoiceService.php`, `JorttClient.php` | Facturatie en boekhoudkoppeling |
| `app/Filament` | Backoffice: resources, opvolgbord, dashboardwidgets |
| `config/hhw.php` | Standaarddomein, factuurafzender, Jortt, social-boosttarieven |
| `database/data/demo.php` | Demodata (bedrijven en vacaturetitels van het huidige platform) |
