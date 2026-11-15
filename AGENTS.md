# Heel Hardinxveld Werkt: projectrichtlijnen

Laravel 13 + Livewire 4 + Tailwind CSS 4 (Vite). Alle gebruikersteksten zijn in het Nederlands (je-vorm, informeel en helder). De code zelf is in het Engels.

## Conventies
- Domeinwaarden leven in `app/Enums` (labels, prijzen en limieten daar, niet in views).
- Publieke zichtbaarheid loopt altijd via `Vacancy::live()` / `Company::listed()`. Een bedrijf is pas zichtbaar met een pakket.
- Pakketlimiet: `Company::canPublishPaidVacancy()`. Stages en vrijwilligerswerk (`EmploymentType::isFree()`) tellen niet mee.
- Herbruikbare stijlen zijn `@utility`-klassen in `resources/css/app.css` (`btn-primary`, `card`, `input`, …). Merkkleur `brand-600` = `#d20929`.
- Formuliervelden: `<x-form.input>`, `<x-form.select>`, `<x-form.textarea>`. Publieke formulieren krijgen `<x-form.honeypot />`.
- Mails gaan via (queued) notificaties. Ontvangers buiten de users-tabel krijgen `Notification::route('mail', …)`.
- Cv's staan op de privé `local`-disk. Download alleen via een controller met autorisatie.
- Externe HTTP (PDOK) wordt in tests geblokkeerd (`Http::preventStrayRequests()`). Gebruik `Http::fake()` of de tabel `postcode_locations`.

## Controleren
- `php artisan test` en `vendor/bin/pint --test` moeten groen zijn.
- Na wijzigingen in views of CSS: `npm run build`.
