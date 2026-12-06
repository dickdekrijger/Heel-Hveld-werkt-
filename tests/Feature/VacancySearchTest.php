<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Livewire\VacancySearch;
use App\Models\Company;
use App\Models\PostcodeLocation;
use App\Models\Sector;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VacancySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_by_term_type_sector_and_hours(): void
    {
        $bouw = Sector::create(['name' => 'Bouw & Infra', 'slug' => 'bouw-infra']);
        $zorg = Sector::create(['name' => 'Zorg & Welzijn', 'slug' => 'zorg-welzijn']);

        Vacancy::factory()->create(['title' => 'Timmerman', 'sector_id' => $bouw->id, 'hours_min' => 38, 'hours_max' => 40]);
        Vacancy::factory()->type(EmploymentType::Volunteer)->create(['title' => 'Gastvrouw', 'sector_id' => $zorg->id, 'hours_min' => 4, 'hours_max' => 8]);
        Vacancy::factory()->type(EmploymentType::Internship)->create(['title' => 'Stagiair bouw', 'sector_id' => $bouw->id, 'hours_min' => 20, 'hours_max' => 20]);

        Livewire::test(VacancySearch::class)
            ->assertSee(['Timmerman', 'Gastvrouw', 'Stagiair bouw'])
            ->set('q', 'timmer')
            ->assertSee('Timmerman')->assertDontSee('Gastvrouw')
            ->set('q', '')
            ->set('types', ['vrijwilliger'])
            ->assertSee('Gastvrouw')->assertDontSee('Timmerman')
            ->set('types', [])
            ->set('sectors', ['bouw-infra'])
            ->assertSee(['Timmerman', 'Stagiair bouw'])->assertDontSee('Gastvrouw')
            ->set('hours', ['12-24'])
            ->assertSee('Stagiair bouw')->assertDontSee('Timmerman');
    }

    public function test_single_sector_query_string_is_supported(): void
    {
        $bouw = Sector::create(['name' => 'Bouw & Infra', 'slug' => 'bouw-infra']);
        Vacancy::factory()->create(['title' => 'Metselaar', 'sector_id' => $bouw->id]);
        Vacancy::factory()->create(['title' => 'Kapper']);

        $this->get('/vacatures?sector=bouw-infra')->assertOk()->assertSee('Metselaar')->assertDontSee('/vacatures/kapper', false); // op de link, want een verzonnen bedrijfsnaam kan "Kapper…" bevatten
    }

    public function test_filters_by_cycling_time_from_postcode(): void
    {
        PostcodeLocation::create(['postcode' => '3371AS', 'latitude' => 51.8276, 'longitude' => 4.8340]);

        $near = Company::factory()->create(['latitude' => 51.8280, 'longitude' => 4.8400]);
        $far = Company::factory()->create(['latitude' => 51.8130, 'longitude' => 4.6600]); // ± 12 km

        Vacancy::factory()->create(['title' => 'Om de hoek', 'company_id' => $near->id]);
        Vacancy::factory()->create(['title' => 'Ver weg', 'company_id' => $far->id]);

        Livewire::test(VacancySearch::class)
            ->set('postcode', '3371 as')
            ->set('maxMinutes', 10)
            ->assertSee('Om de hoek')
            ->assertDontSee('Ver weg')
            ->set('mode', 'fietsen')
            ->set('maxMinutes', 30)
            ->assertSee('Om de hoek');
    }

    public function test_invalid_postcode_shows_message_and_keeps_results(): void
    {
        Vacancy::factory()->create(['title' => 'Bakker']);

        Livewire::test(VacancySearch::class)
            ->set('postcode', 'abc')
            ->assertSee('Vul een geldige postcode in')
            ->assertSee('Bakker');
    }
}
