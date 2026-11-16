# Export uit het huidige platform

Alleen-lezen export van één site uit de oude Filament-backoffice, als bron voor `php artisan hhw:import`.
De scripts openen lijsten en bewerkpagina's en lezen de formulierdata uit de Livewire-snapshot; ze slaan niets op.

```bash
HHW_U=jouw@email HHW_P=... node login.cjs          # bewaart de sessie in state.json
node crawl.cjs                                      # alle onderdelen; of: node crawl.cjs companies vacancies
python3 normalize.py export snapshot.json           # omzetten naar het formaat van de herbouw
php artisan hhw:import snapshot.json --images       # inladen (vervangt bedrijven, vacatures enz.)
```

- `crawl.cjs` filtert op site 1 (Heel Hardinxveld Werkt). Pas `filter: { site_id: '1' }` aan voor een andere site.
- **`state.json`, `export/` en `snapshot.json` bevatten een inlogsessie en persoonsgegevens. Nooit committen.**
- Cv-bestanden van sollicitanten worden niet gedownload; alleen het pad staat in de snapshot.
- Wachtwoorden zijn niet uit te lezen: werkgevers en werkzoekenden zetten een nieuw wachtwoord via "Wachtwoord vergeten".
