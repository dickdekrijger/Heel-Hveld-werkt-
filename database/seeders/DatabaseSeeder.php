<?php

namespace Database\Seeders;

use App\Enums\CompanyOrigin;
use App\Enums\CrmStatus;
use App\Enums\Role;
use App\Enums\VacancyStatus;
use App\Models\Company;
use App\Models\Sector;
use App\Models\Site;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\InvoiceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SectorSeeder::class);
        $site = Site::default(); // maakt Heel Hardinxveld Werkt aan als die er nog niet is

        if (app()->isProduction()) {
            return; // In productie alleen de basisdata (sectoren en de standaardsite).
        }

        $data = require database_path('data/demo.php');

        $site->update([
            'gtm_id' => null,
            'partners' => [
                ...Site::defaultPartners('Hardinxveld-Giessendam'),
            ],
        ]);
        $partners = $site->partners;
        $partners[0]['logo'] = 'images/partners/gemeente-hardinxveld-giessendam.png';
        $partners[0]['footer_name'] = "Gemeente\nHardinxveld-Giessendam";
        $site->update(['partners' => $partners, 'jortt_tradename' => 'Heel Hardinxveld Werkt']);

        foreach ($data['sites'] as [$municipality, $kind, $color]) {
            Site::create([
                'name' => "Heel {$municipality} Werkt",
                'domain' => 'heel'.Str::slug($municipality, '').'werkt.nl',
                'municipality' => $municipality,
                'province' => 'Zuid-Holland',
                'place_kind' => $kind,
                'brand_color' => $color,
                'email' => 'info@heel'.Str::slug($municipality, '').'werkt.nl',
                'partners' => Site::defaultPartners($municipality),
            ]);
        }
        $sectors = Sector::pluck('id', 'name');

        $companies = collect($data['companies'])->map(function (array $info, string $name) use ($sectors) {
            [$sector, $package, $website] = $info;
            // Spreid de demo-bedrijven over het dorp (Giessendam → Boven-Hardinxveld).
            $seed = crc32($name);

            return Company::create([
                'site_id' => Site::default()->id,
                'is_verified' => true,
                'crm_status' => CrmStatus::Customer,
                'origin' => $package === 'groot' ? CompanyOrigin::Prepared : CompanyOrigin::SelfRegistered,
                'name' => $name,
                'sector_id' => $sectors[$sector],
                'package' => $package,
                'package_started_at' => now()->subMonths(3),
                'website' => $website,
                'city' => 'Hardinxveld-Giessendam',
                'email' => 'info@'.Str::slug(Str::before($name, ' B.V.')).'.example',
                'phone' => '0184 '.substr((string) $seed, 0, 6),
                'latitude' => 51.8195 + ($seed % 1500) / 100000,
                'longitude' => 4.8050 + (intdiv($seed, 1500) % 9000) / 100000,
                'about' => "{$name} is een bedrijf uit Hardinxveld-Giessendam. Wij werken met vakmensen uit de regio en houden van korte lijnen, aanpakken en samen bouwen aan het dorp.",
            ]);
        })->keyBy('name');

        foreach ($data['vacancies'] as $i => $row) {
            [$companyName, $title, $type, $min, $max] = $row;
            $company = $companies[$companyName];

            Vacancy::create([
                'company_id' => $company->id,
                'sector_id' => isset($row[5]) ? $sectors[$row[5]] : $company->sector_id,
                'title' => $title,
                'employment_type' => $type,
                'hours_min' => $min,
                'hours_max' => $max,
                'salary_min' => in_array($type, ['fulltime', 'parttime'], true) && $i % 3 === 0 ? 2600 + ($i * 37) % 900 : null,
                'salary_max' => in_array($type, ['fulltime', 'parttime'], true) && $i % 3 === 0 ? 3600 + ($i * 53) % 1200 : null,
                'location' => 'Hardinxveld-Giessendam',
                'description' => $this->description($title, $company->name, $type),
                'status' => VacancyStatus::Published,
                'published_at' => now()->subDays(($i * 3) % 45)->subHours($i),
                'closes_at' => $i % 4 === 0 ? now()->addWeeks(3 + $i % 5) : null,
                'views' => ($i * 17) % 140,
            ]);
        }

        // Facturen: jaarfactuur per betalende klant, deels betaald, enkele vervallen.
        $invoices = app(InvoiceService::class);
        $companies->filter(fn ($c) => $c->package?->monthlyPrice())->values()->each(function (Company $company, int $i) use ($invoices) {
            $this->travelTo(now()->subDays(75 - $i * 3), function () use ($company, $invoices, $i) {
                $invoice = $invoices->finalize($invoices->annual($company, $company->package));
                $invoice->forceFill(['mailed_at' => now()])->save();
                if ($i % 3 !== 0) {
                    $invoices->markPaid($invoice);
                }
            });
        });

        // Prospects voor het opvolgbord (door ons voorbereid, nog geen klant).
        $statuses = [CrmStatus::New, CrmStatus::New, CrmStatus::New, CrmStatus::ReadyForUpdate, CrmStatus::Mailed, CrmStatus::Mailed, CrmStatus::Called, CrmStatus::FollowUp, CrmStatus::Agreed, CrmStatus::NotInterested];
        foreach ($data['prospects'] as $i => $name) {
            $status = $statuses[$i % count($statuses)];
            Company::create([
                'site_id' => Site::default()->id,
                'name' => $name,
                'city' => 'Hardinxveld-Giessendam',
                'email' => 'info@'.Str::slug($name).'.example',
                'phone' => '0184 6'.str_pad((string) (($i * 7919) % 100000), 5, '0', STR_PAD_LEFT),
                'origin' => CompanyOrigin::Prepared,
                'crm_status' => $status,
                'is_verified' => false,
                'invited_at' => in_array($status, [CrmStatus::Mailed, CrmStatus::Called, CrmStatus::FollowUp, CrmStatus::Agreed], true) ? now()->subDays(17 - $i % 9) : null,
                'mail_refused_at' => $status === CrmStatus::NotInterested ? now()->subDays(5) : null,
                'board_position' => $i,
            ]);
        }

        User::create([
            'name' => 'Beheerder',
            'email' => 'beheer@heelhardinxveldwerkt.nl',
            'password' => 'wachtwoord',
            'role' => Role::Admin,
        ]);

        User::create([
            'name' => 'Den Dunnen Hoveniers',
            'email' => 'werkgever@example.com',
            'password' => 'wachtwoord',
            'role' => Role::Employer,
            'company_id' => $companies['Den Dunnen Hoveniers B.V.']->id,
        ]);

        User::create([
            'name' => 'Sanne de Jong',
            'email' => 'werkzoekende@example.com',
            'password' => 'wachtwoord',
            'role' => Role::Candidate,
            'postcode' => '3371AS',
            'city' => 'Hardinxveld-Giessendam',
            'headline' => 'Hovenier met 5 jaar ervaring',
        ]);
    }

    private function travelTo(Carbon $moment, callable $callback): void
    {
        Carbon::setTestNow($moment);
        try {
            $callback();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function description(string $title, string $company, string $type): string
    {
        $intro = match ($type) {
            'vrijwilliger' => "Heb je een paar uur per week over en wil je iets betekenen voor het dorp? Bij {$company} zoeken we een enthousiaste vrijwilliger als **{$title}**.",
            'stage' => "Ben je op zoek naar een leerzame stageplek dicht bij huis? {$company} biedt een stageplaats als **{$title}**.",
            default => "{$company} groeit en zoekt een nieuwe collega als **{$title}**. Werken dicht bij huis, in een team waar je elkaar kent.",
        };

        return <<<MD
        {$intro}

        ## Wat ga je doen?

        - Je werkt mee aan afwisselende klussen en projecten in en rond Hardinxveld-Giessendam
        - Je pakt zelfstandig taken op en denkt mee over verbeteringen
        - Je werkt nauw samen met collega's die je bij naam kent

        ## Wie zoeken wij?

        - Je bent betrouwbaar, leergierig en houdt van aanpakken
        - Ervaring is mooi, motivatie is belangrijker
        - Je woont in of rond Hardinxveld-Giessendam

        ## Wat bieden wij?

        - Een fijne werkplek op fietsafstand
        - Ruimte om te leren en te groeien
        - Een team met korte lijnen

        Interesse? Solliciteer direct via Heel Hardinxveld Werkt.
        MD;
    }
}
