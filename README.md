# Heel Hardinxveld Werkt

Het vacatureplatform van en voor Hardinxveld-Giessendam: alle banen, bijbanen, stages en
vrijwilligerswerk uit het dorp op één plek. Een samenwerking van de Gemeente
Hardinxveld-Giessendam en MUSTANG B.V.

Dit is de herbouw van [heelhardinxveldwerkt.nl](https://heelhardinxveldwerkt.nl) op
**Laravel 13, Livewire 4 en Tailwind CSS 4**.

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

**Beheer** (`/beheer`)
- Kerncijfers, bedrijven en pakketten, vacaturemoderatie, meedoen-aanvragen (met status en notities) en berichten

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
| Beheer | `beheer@heelhardinxveldwerkt.nl` |
| Werkgever (Den Dunnen Hoveniers) | `werkgever@example.com` |
| Werkzoekende | `werkzoekende@example.com` |

## Productie

- Database: MySQL of PostgreSQL (`DB_*` in `.env`)
- Mail: stel `MAIL_*` in. Notificaties en alerts gaan via de queue, dus draai `php artisan queue:work`.
- Scheduler (`* * * * * php artisan schedule:run`):
  - `alerts:weekly`: vrijdag 08:00, wekelijkse vacature-alerts
  - `vacancies:close-expired`: dagelijks, sluit verlopen vacatures
- `php artisan storage:link` voor bedrijfslogo's. Cv's staan privé op de `local`-disk en zijn alleen via geautoriseerde downloads bereikbaar.
- In productie seedt `db:seed` alleen de sectoren.
- Migratie van het huidige platform: zet bedrijven, vacatures en accounts over vanuit de oude database. Het historische aantal matches stel je in met `HHW_MATCHES_OFFSET`.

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
| `config/hhw.php` | Contactgegevens, gemeente-adres, social-boosttarieven |
| `database/data/demo.php` | Demodata (bedrijven en vacaturetitels van het huidige platform) |
