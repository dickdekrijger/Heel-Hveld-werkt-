<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Site;
use App\Models\Vacancy;
use App\Support\BrandPalette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_domain_shows_only_its_own_vacancies_and_branding(): void
    {
        $default = Site::default();
        $other = Site::factory()->create(['name' => 'Heel Sliedrecht Werkt', 'domain' => 'heelsliedrechtwerkt.test', 'municipality' => 'Sliedrecht', 'brand_color' => '#0057a8']);

        $here = Vacancy::factory()->create(['title' => 'Bakker in Hardinxveld', 'company_id' => Company::factory()->create(['site_id' => $default->id])]);
        $there = Vacancy::factory()->create(['title' => 'Lasser in Sliedrecht', 'company_id' => Company::factory()->create(['site_id' => $other->id])]);

        $this->assertSame($other->id, $there->site_id);

        $this->get('http://heelsliedrechtwerkt.test/')
            ->assertOk()
            ->assertSee('Heel Sliedrecht Werkt')
            ->assertSee('Lasser in Sliedrecht')
            ->assertDontSee('Bakker in Hardinxveld')
            ->assertSee('--color-brand-600:#0057a8', false);

        $this->get('http://www.heelsliedrechtwerkt.test/vacatures/'.$here->slug)->assertNotFound();
        $this->get('http://heelsliedrechtwerkt.test/vacatures/'.$there->slug)->assertOk();

        // Onbekend domein valt terug op de standaardsite.
        $this->get('http://localhost/')->assertSee('Bakker in Hardinxveld')->assertDontSee('Lasser in Sliedrecht');
    }

    public function test_texts_follow_the_place_kind_and_can_be_overridden(): void
    {
        $city = Site::factory()->create(['municipality' => 'Gorinchem', 'place_kind' => 'stad', 'name' => 'Heel Gorinchem Werkt']);

        $this->assertSame('Alle banen, bijbanen, stages en vrijwilligerswerk uit onze stad op één plek.', $city->text('home_intro'));
        $this->assertSame('Voor en door Gorinchem', $city->text('home_eyebrow'));

        $city->update(['texts' => ['home_heading' => 'Werken in {gemeente}']]);
        $this->assertSame('Werken in Gorinchem', $city->fresh()->text('home_heading'));
    }

    public function test_light_brand_colour_gets_dark_button_text(): void
    {
        $this->assertTrue(BrandPalette::isLight('#f4b400'));
        $this->assertStringContainsString('--color-on-brand:#18181b', BrandPalette::css('#f4b400'));
        $this->assertStringContainsString('--color-on-brand:#ffffff', BrandPalette::css('#d20929'));
    }

    public function test_unverified_prospects_are_not_public(): void
    {
        $prospect = Company::factory()->prospect()->create(['name' => 'Prospect BV']);

        $this->get('/bedrijven')->assertDontSee('Prospect BV');
        $this->get(route('companies.show', $prospect))->assertNotFound();
    }
}
