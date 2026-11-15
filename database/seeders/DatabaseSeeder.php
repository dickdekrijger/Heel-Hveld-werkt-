<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\VacancyStatus;
use App\Models\Company;
use App\Models\Sector;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SectorSeeder::class);

        if (app()->isProduction()) {
            return; // In productie alleen de basisdata (sectoren).
        }

        $data = require database_path('data/demo.php');
        $sectors = Sector::pluck('id', 'name');

        $companies = collect($data['companies'])->map(function (array $info, string $name) use ($sectors) {
            [$sector, $package, $website] = $info;
            // Spreid de demo-bedrijven over het dorp (Giessendam → Boven-Hardinxveld).
            $seed = crc32($name);

            return Company::create([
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
