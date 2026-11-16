<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Site;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Leest een snapshot van het huidige platform in (gemaakt met de export uit de oude backoffice).
 * Bewaart de originele ID's, zodat links en koppelingen kloppen. Tijdens het importeren
 * staan model-events uit: er gaan geen alertmails uit en het logboek krijgt alleen de
 * geïmporteerde historie.
 *
 * Let op: de snapshot bevat persoonsgegevens. Zet hem nooit in de (publieke) repository.
 */
#[Signature('hhw:import {path : Pad naar de snapshot (JSON)} {--images : Logo\'s en foto\'s downloaden van het oude platform} {--force : Niet om bevestiging vragen}')]
#[Description('Importeer de data van het huidige Heel … Werkt-platform (vervangt bestaande bedrijven, vacatures enz.)')]
class ImportSnapshot extends Command
{
    private const EVENTS = [
        'aangemaakt' => 'aangemaakt', 'bijgewerkt' => 'bijgewerkt', 'gewijzigd' => 'bijgewerkt', 'verwijderd' => 'verwijderd',
        'hersteld' => 'hersteld', 'ingelogd' => 'ingelogd', 'gemaild' => 'gemaild', 'verstuurd' => 'gemaild',
    ];

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("Bestand niet gevonden: {$path}");

            return self::FAILURE;
        }

        $snap = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (! $this->option('force') && ! $this->confirm('Dit vervangt alle bedrijven, vacatures, sollicitaties, facturen en meedoen-data. Doorgaan?')) {
            return self::FAILURE;
        }

        Model::withoutEvents(fn () => DB::transaction(fn () => $this->import($snap)));

        if ($this->option('images')) {
            $this->downloadImages($snap);
        }

        $this->table(['Onderdeel', 'Aantal'], collect($snap)->filter(fn ($v) => is_array($v) && array_is_list($v))->map(fn ($v, $k) => [$k, count($v)])->values()->all());
        $this->info('Import klaar. Werkgevers zetten hun wachtwoord via "Wachtwoord vergeten" (wachtwoorden zijn niet overgenomen).');

        return self::SUCCESS;
    }

    private function import(array $snap): void
    {
        foreach (['activities', 'invoice_lines', 'invoices', 'participation_offers', 'participation_requests', 'vacancy_alerts',
            'saved_vacancies', 'company_followers', 'applications', 'vacancies'] as $table) {
            DB::table($table)->delete();
        }
        DB::table('users')->where('role', '!=', Role::Admin->value)->delete();
        DB::table('companies')->delete();

        $site = $this->importSite($snap['site']);
        $now = now();
        $ts = fn ($v) => $v ? Carbon::parse($v)->setTimezone(config('app.timezone'))->toDateTimeString() : null;

        // Sectoren (bijwerken op slug, ID's van het oude platform)
        DB::table('sectors')->delete();
        $this->insert('sectors', array_map(fn ($s) => [
            'id' => $s['id'], 'name' => $s['name'], 'slug' => $s['slug'], 'position' => 0, 'created_at' => $now, 'updated_at' => $now,
        ], $snap['sectors']));

        $this->insert('companies', array_map(fn ($c) => [
            'id' => $c['id'], 'site_id' => $site->id, 'name' => $c['name'], 'slug' => $c['slug'] ?: Str::slug($c['name']).'-'.$c['id'],
            'sector_id' => $c['sector_id'], 'kvk_number' => $c['kvk_number'], 'email' => $c['email'], 'phone' => $c['phone'],
            'website' => $c['website'], 'address' => $c['address'], 'postcode' => $c['postcode'], 'city' => $c['city'],
            'latitude' => $c['latitude'], 'longitude' => $c['longitude'], 'about' => $c['about'], 'logo_path' => $c['logo_path'],
            'package' => $c['package'], 'package_started_at' => $ts($c['package_started_at']) ?? ($c['package'] ? $ts($c['created_at']) : null),
            'is_active' => true, 'crm_status' => $c['crm_status'], 'origin' => $c['origin'], 'is_verified' => $c['is_verified'],
            'is_free' => $c['is_free'], 'invited_at' => $ts($c['invited_at']), 'mail_refused_at' => $ts($c['mail_refused_at']),
            'billing_street' => $c['billing_street'], 'billing_postcode' => $c['billing_postcode'], 'billing_city' => $c['billing_city'],
            'invoice_email' => $c['invoice_email'], 'jortt_customer_id' => $c['jortt_customer_id'], 'board_position' => 0,
            'created_at' => $ts($c['created_at']) ?? $now, 'updated_at' => $now, 'deleted_at' => $ts($c['deleted_at']),
        ], $snap['companies']));
        $companyIds = array_flip(array_column($snap['companies'], 'id'));

        $coords = DB::table('companies')->pluck('latitude', 'id');
        $lngs = DB::table('companies')->pluck('longitude', 'id');
        $this->insert('vacancies', array_map(fn ($v) => [
            'id' => $v['id'], 'site_id' => $site->id, 'company_id' => $v['company_id'], 'sector_id' => $v['sector_id'],
            'title' => $v['title'], 'slug' => $v['slug'] ?: Str::slug($v['title']).'-'.$v['id'], 'employment_type' => $v['employment_type'],
            'hours_min' => $v['hours_min'], 'hours_max' => $v['hours_max'], 'salary_min' => $v['salary_min'], 'salary_max' => $v['salary_max'],
            'salary_period' => $v['salary_period'], 'remote_possible' => $v['remote_possible'], 'location' => $v['location'],
            'latitude' => $coords[$v['company_id']] ?? null, 'longitude' => $lngs[$v['company_id']] ?? null,
            'description' => $v['description'] ?: '', 'apply_url' => $v['source_url'],
            'status' => $v['closes_at'] && $v['closes_at'] < today()->toDateString() ? 'closed' : $v['status'],
            'published_at' => $ts($v['published_at']), 'closes_at' => $v['closes_at'], 'views' => $v['views'],
            'created_at' => $ts($v['created_at']) ?? $now, 'updated_at' => $now, 'deleted_at' => $ts($v['deleted_at']),
        ], array_filter($snap['vacancies'], fn ($v) => isset($companyIds[$v['company_id']]))));
        $vacancyIds = array_flip(DB::table('vacancies')->pluck('id')->all());

        // Werkzoekenden en beheerders
        $existing = DB::table('users')->pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $users = array_filter($snap['users'], fn ($u) => ! isset($existing[strtolower($u['email'])]));
        $this->insert('users', array_map(fn ($u) => [
            'id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'password' => Hash::make(Str::random(40)),
            'role' => $u['role'], 'phone' => $u['phone'], 'city' => $u['city'], 'headline' => $u['headline'], 'about' => $u['about'],
            'cv_path' => $u['cv_path'], 'cv_searchable' => $u['cv_searchable'], 'created_at' => $ts($u['created_at']) ?? $now, 'updated_at' => $now,
        ], $users));
        $userIds = array_flip(DB::table('users')->pluck('id')->all());

        $this->insert('applications', array_map(fn ($a) => [
            'id' => $a['id'], 'site_id' => $site->id, 'vacancy_id' => $a['vacancy_id'],
            'user_id' => isset($userIds[$a['user_id']]) ? $a['user_id'] : null, 'name' => $a['name'], 'email' => $a['email'],
            'phone' => $a['phone'], 'motivation' => $a['motivation'], 'cv_path' => $a['cv_path'], 'status' => $a['status'],
            'is_spam' => $a['is_spam'], 'created_at' => $ts($a['created_at']) ?? $now, 'updated_at' => $now,
        ], array_filter($snap['applications'], fn ($a) => isset($vacancyIds[$a['vacancy_id']]))));

        // Werkgeversaccounts voor klanten (wachtwoord zetten via "Wachtwoord vergeten")
        $taken = DB::table('users')->pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $employers = [];
        foreach ($snap['companies'] as $c) {
            $email = strtolower((string) $c['email']);
            if ($c['crm_status'] === 'klant' && $email && ! isset($taken[$email]) && ! $c['deleted_at']) {
                $taken[$email] = true;
                $employers[] = ['name' => $c['name'], 'email' => $c['email'], 'password' => Hash::make(Str::random(40)),
                    'role' => Role::Employer->value, 'company_id' => $c['id'], 'created_at' => $now, 'updated_at' => $now];
            }
        }
        $this->insert('users', $employers);

        $this->insert('vacancy_alerts', array_map(fn ($a) => [
            'site_id' => $site->id, 'email' => strtolower($a['email']), 'sector_id' => $a['sector_id'], 'frequency' => $a['frequency'],
            'token' => Str::random(48), 'confirmed_at' => $this->dutchDate($a['confirmed_at']), 'last_sent_at' => $this->dutchDate($a['last_sent_at']),
            'created_at' => $this->dutchDate($a['created_at']) ?? $now, 'updated_at' => $now,
        ], $snap['alerts']));

        $this->insert('participation_requests', array_map(fn ($r) => [
            'id' => $r['id'], 'site_id' => $site->id, 'user_id' => isset($userIds[$r['user_id']]) ? $r['user_id'] : null,
            'type' => $r['type'] ?: 'vrijwilligerswerk', 'name' => $r['name'], 'email' => $r['email'], 'phone' => $r['phone'],
            'hours_per_week' => $r['hours_per_week'], 'interests' => $r['interests'], 'status' => $r['status'], 'notes' => $r['notes'],
            'created_at' => $ts($r['created_at']) ?? $now, 'updated_at' => $now,
        ], $snap['participation_requests']));

        $this->insert('participation_offers', array_map(fn ($o) => [
            'id' => $o['id'], 'site_id' => $site->id, 'company_id' => isset($companyIds[$o['company_id']]) ? $o['company_id'] : null,
            'name' => $o['name'], 'organisation' => $o['organisation'], 'email' => $o['email'], 'message' => $o['message'],
            'type' => $o['type'], 'status' => $o['status'], 'notes' => $o['notes'], 'created_at' => $ts($o['created_at']) ?? $now, 'updated_at' => $now,
        ], $snap['participation_offers']));

        $invoices = array_values(array_filter($snap['invoices'], fn ($i) => isset($companyIds[$i['company_id']])));
        $invoiceIds = array_flip(array_column($invoices, 'id'));
        $this->insert('invoices', array_map(fn ($i) => [
            'id' => $i['id'], 'number' => $i['number'], 'site_id' => $site->id, 'company_id' => $i['company_id'], 'credits_invoice_id' => null,
            'status' => $i['status'], 'invoice_date' => $i['invoice_date'], 'due_date' => $i['due_date'], 'period_start' => $i['period_start'],
            'period_end' => $i['period_end'], 'subtotal' => $i['subtotal'], 'vat' => $i['vat'], 'total' => $i['total'], 'notes' => $i['notes'],
            'mailed_at' => $ts($i['mailed_at']), 'reminded_at' => $ts($i['reminded_at']), 'paid_at' => $i['status'] === 'betaald' ? ($ts($i['mailed_at']) ?? $now) : null,
            'jortt_id' => $i['jortt_id'], 'created_at' => $ts($i['created_at']) ?? $now, 'updated_at' => $now,
        ], $invoices));
        foreach ($invoices as $i) {
            if ($i['credits_invoice_id'] && isset($invoiceIds[$i['credits_invoice_id']])) {
                DB::table('invoices')->where('id', $i['id'])->update(['credits_invoice_id' => $i['credits_invoice_id']]);
            }
        }
        $lines = [];
        foreach ($invoices as $i) {
            foreach ($i['lines'] as $pos => $l) {
                $lines[] = ['invoice_id' => $i['id'], 'description' => $l['description'], 'quantity' => $l['quantity'], 'unit_price' => $l['unit_price'],
                    'vat_rate' => $l['vat_rate'], 'position' => $pos, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        $this->insert('invoice_lines', $lines);

        // Logboek: historie van het oude platform, met de naam van wie het deed
        $byName = DB::table('users')->pluck('id', 'name');
        $this->insert('activities', array_map(fn ($a) => [
            'causer_id' => $byName[$a['causer']] ?? null,
            'event' => self::EVENTS[Str::lower((string) $a['event'])] ?? Str::slug((string) $a['event']) ?: 'bijgewerkt',
            'description' => Str::limit((string) $a['description'], 250, ''),
            'properties' => json_encode(array_filter(['wie' => $a['causer'], 'soort' => $a['subject_type'], 'details' => $a['details'], 'bron' => 'oud platform'])),
            'created_at' => $this->dutchDate($a['when']) ?? $now,
        ], $snap['activities']));

        // SQLite/Postgres: sequences laten doorlopen na expliciete ID's
        if (DB::getDriverName() === 'pgsql') {
            foreach (['sectors', 'companies', 'vacancies', 'users', 'applications', 'participation_requests', 'participation_offers', 'invoices'] as $t) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$t}', 'id'), coalesce(max(id), 1)) FROM {$t}");
            }
        }
    }

    private function importSite(array $s): Site
    {
        $site = Site::find($s['id']) ?? Site::where('domain', $s['domain'])->first() ?? new Site;
        $site->forceFill([
            'name' => $s['name'], 'domain' => $s['domain'], 'municipality' => $s['municipality'], 'province' => $s['province'],
            'place_kind' => array_key_exists($s['place_kind'], Site::PLACE_KINDS) ? $s['place_kind'] : 'dorp',
            'email' => $s['email'], 'mail_from' => $s['mail_from'], 'phone' => $s['phone'], 'street' => $s['street'],
            'postcode' => $s['postcode'], 'city' => $s['city'], 'walk_in_hours' => $s['walk_in_hours'],
            'municipality_contact' => $s['municipality_contact'], 'brand_color' => $s['brand_color'], 'gtm_id' => $s['gtm_id'],
            'logo_path' => $s['logo_path'], 'favicon_path' => $s['favicon_path'], 'coat_of_arms_path' => $s['coat_of_arms_path'],
            'photos' => $s['photos'] ?: null, 'texts' => $s['texts'] ?: null, 'partners' => $s['partners'] ?: null,
            'jortt_tradename' => $s['jortt_tradename'], 'jortt_tradename_id' => $s['jortt_tradename_id'], 'is_active' => true,
        ]);
        $site->save();

        return $site;
    }

    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    /** "03-11-2026 11:52" of "03-11-2026" → datetime-string. */
    private function dutchDate(?string $value): ?string
    {
        if (! $value || ! preg_match('/^(\d{2})-(\d{2})-(\d{4})(?:\s+(\d{2}):(\d{2}))?/', trim($value), $m)) {
            return null;
        }

        return sprintf('%s-%s-%s %s:%s:00', $m[3], $m[2], $m[1], $m[4] ?? '00', $m[5] ?? '00');
    }

    private function downloadImages(array $snap): void
    {
        $base = 'https://'.$snap['site']['domain'].'/storage/';
        $bar = $this->output->createProgressBar(count($snap['images']));
        foreach ($snap['images'] as $path) {
            $bar->advance();
            if (Storage::disk('public')->exists($path)) {
                continue;
            }
            try {
                $response = Http::timeout(20)->get($base.$path);
                if ($response->successful()) {
                    Storage::disk('public')->put($path, $response->body());
                }
            } catch (Throwable) {
                // ontbrekende afbeelding: overslaan
            }
        }
        $bar->finish();
        $this->newLine();
    }
}
