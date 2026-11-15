<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            ['/'], ['/vacatures'], ['/bedrijven'], ['/meedoen'], ['/werkgevers/pakketten'],
            ['/over-ons'], ['/privacy'], ['/inloggen'], ['/registreren'],
            ['/werkgevers/inloggen'], ['/werkgevers/registreren'], ['/wachtwoord-vergeten'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders(string $url): void
    {
        Vacancy::factory()->count(3)->create();

        $this->get($url)->assertOk()->assertSee('Heel Hardinxveld Werkt', false);
    }

    public function test_home_shows_latest_live_vacancies_only(): void
    {
        $live = Vacancy::factory()->create(['title' => 'Live timmerman']);
        Vacancy::factory()->draft()->create(['title' => 'Geheime concept']);
        Vacancy::factory()->create([
            'title' => 'Van bedrijf zonder pakket',
            'company_id' => Company::factory()->withoutPackage(),
        ]);

        $this->get('/')
            ->assertSee($live->title)
            ->assertDontSee('Geheime concept')
            ->assertDontSee('Van bedrijf zonder pakket');
    }

    public function test_vacancy_detail_is_public_when_live(): void
    {
        $vacancy = Vacancy::factory()->create(['description' => "## Wie zoeken wij?\n\n- Rijbewijs B"]);

        $this->get(route('vacancies.show', $vacancy))
            ->assertOk()
            ->assertSee('<h2>Wie zoeken wij?</h2>', false)
            ->assertSee('JobPosting', false);

        $this->assertSame(1, $vacancy->fresh()->views);
    }

    public function test_draft_vacancy_is_hidden_from_public(): void
    {
        $vacancy = Vacancy::factory()->draft()->create();

        $this->get(route('vacancies.show', $vacancy))->assertNotFound();
    }

    public function test_expired_vacancy_is_hidden(): void
    {
        $vacancy = Vacancy::factory()->create(['closes_at' => now()->subDay()]);

        $this->get(route('vacancies.show', $vacancy))->assertNotFound();
    }

    public function test_owner_can_preview_draft(): void
    {
        $vacancy = Vacancy::factory()->draft()->create();

        $this->actingAs($this->employer($vacancy->company))
            ->get(route('vacancies.show', $vacancy))
            ->assertOk()
            ->assertSee('Voorbeeldweergave');
    }

    public function test_company_without_package_is_not_listed(): void
    {
        $listed = Company::factory()->create(['name' => 'Zichtbaar BV']);
        $hidden = Company::factory()->withoutPackage()->create(['name' => 'Onzichtbaar BV']);

        $this->get('/bedrijven')->assertSee('Zichtbaar BV')->assertDontSee('Onzichtbaar BV');
        $this->get(route('companies.show', $hidden))->assertNotFound();
        $this->get(route('companies.show', $listed))->assertOk();
    }

    public function test_description_html_is_sanitised(): void
    {
        $vacancy = Vacancy::factory()->create(['description' => 'Hallo <script>alert(1)</script> [klik](javascript:alert(1))']);

        $this->get(route('vacancies.show', $vacancy))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }
}
