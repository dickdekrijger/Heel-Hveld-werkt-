<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Site;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ImportSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_is_imported_with_original_ids_and_no_side_effects(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $this->artisan('hhw:import', ['path' => base_path('tests/fixtures/snapshot.json'), '--force' => true])->assertSuccessful();

        $site = Site::find(1);
        $this->assertSame('Heel Testdorp Werkt', $site->name);
        $this->assertSame('Alles uit ons dorp.', $site->text('home_intro'));

        $klant = Company::find(500);
        $this->assertTrue($klant->isListed());
        $this->assertFalse(Company::find(501)->isListed());
        $this->assertSame('gemaild', Company::find(501)->crm_status->value);

        $this->assertSame(EmploymentType::Temporary, Vacancy::find(7000)->employment_type);
        $this->assertSame(1, Vacancy::live()->count()); // de verlopen vacature telt niet mee
        $this->assertSame('closed', Vacancy::find(7001)->status->value);

        $this->assertSame(1, User::where('role', 'employer')->where('company_id', 500)->count());
        $this->assertModelExists($admin); // bestaande beheerders blijven
        $this->assertNotNull(VacancyAlert::sole()->confirmed_at);
        $this->assertSame(1, Invoice::find(28)->lines()->count());
        $this->assertSame('Dick', Activity::sole()->properties['wie']);

        Mail::assertNothingQueued();
        Mail::assertNothingSent();

        $this->get('/')->assertOk()->assertSee('Timmerman');
        $this->get('/vacatures/timmerman')->assertOk()->assertSee('Tijdelijk');
    }
}
