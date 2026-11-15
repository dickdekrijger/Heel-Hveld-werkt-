<?php

namespace Tests\Feature;

use App\Enums\Package;
use App\Enums\Role;
use App\Enums\VacancyStatus;
use App\Models\Company;
use App\Models\Sector;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function vacancyPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Timmerman',
            'sector_id' => Sector::factory()->create()->id,
            'employment_type' => 'fulltime',
            'hours_min' => 32,
            'hours_max' => 40,
            'location' => 'Hardinxveld-Giessendam',
            'description' => 'Kom bij ons werken.',
            'action' => 'publish',
        ], $overrides);
    }

    public function test_employer_registration_creates_company_and_account(): void
    {
        $this->post(route('employer.register'), [
            'company_name' => 'Bakkerij Bol',
            'email' => 'bakker@example.com',
            'kvk_number' => '12345678',
            'package' => 'middel',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
        ])->assertRedirect(route('employer.dashboard'));

        $user = User::where('email', 'bakker@example.com')->sole();
        $this->assertSame(Role::Employer, $user->role);
        $this->assertSame('Bakkerij Bol', $user->company->name);
        $this->assertSame(Package::Medium, $user->company->package);
        $this->assertTrue($user->company->isListed());
    }

    public function test_publishing_without_package_keeps_draft_and_asks_for_package(): void
    {
        $employer = $this->employer(Company::factory()->withoutPackage()->create());

        $this->actingAs($employer)->post(route('employer.vacancies.store'), $this->vacancyPayload())
            ->assertRedirect(route('employer.package'));

        $this->assertSame(VacancyStatus::Draft, Vacancy::sole()->status);
    }

    public function test_package_limit_is_enforced_for_paid_vacancies(): void
    {
        $company = Company::factory()->package(Package::Small)->create();
        Vacancy::factory()->count(2)->create(['company_id' => $company->id]);
        $employer = $this->employer($company);

        $this->actingAs($employer)->post(route('employer.vacancies.store'), $this->vacancyPayload())
            ->assertSessionHasErrors('limit');

        $this->assertSame(1, Vacancy::where('status', VacancyStatus::Draft)->count());
    }

    public function test_internships_and_volunteering_do_not_count_towards_limit(): void
    {
        $company = Company::factory()->package(Package::Small)->create();
        Vacancy::factory()->count(2)->create(['company_id' => $company->id]);
        $employer = $this->employer($company);

        $this->actingAs($employer)->post(route('employer.vacancies.store'), $this->vacancyPayload(['employment_type' => 'stage']));

        $this->assertSame(3, Vacancy::where('status', VacancyStatus::Published)->count());
    }

    public function test_employer_can_edit_close_and_delete_own_vacancy(): void
    {
        $vacancy = Vacancy::factory()->create();
        $employer = $this->employer($vacancy->company);

        $this->actingAs($employer)->put(route('employer.vacancies.update', $vacancy), $this->vacancyPayload(['title' => 'Nieuwe titel', 'action' => 'save']));
        $this->assertSame('Nieuwe titel', $vacancy->fresh()->title);

        $this->actingAs($employer)->patch(route('employer.vacancies.status', $vacancy), ['status' => 'closed']);
        $this->assertSame(VacancyStatus::Closed, $vacancy->fresh()->status);

        $this->actingAs($employer)->delete(route('employer.vacancies.destroy', $vacancy));
        $this->assertModelMissing($vacancy);
    }

    public function test_employer_cannot_touch_other_companies_vacancy(): void
    {
        $vacancy = Vacancy::factory()->create();

        $this->actingAs($this->employer())->get(route('employer.vacancies.edit', $vacancy))->assertNotFound();
        $this->actingAs($this->employer())->delete(route('employer.vacancies.destroy', $vacancy))->assertNotFound();
        $this->assertModelExists($vacancy);
    }

    public function test_downgrading_below_live_count_is_refused(): void
    {
        $company = Company::factory()->package(Package::Medium)->create();
        Vacancy::factory()->count(3)->create(['company_id' => $company->id]);

        $this->actingAs($this->employer($company))
            ->put(route('employer.package.update'), ['package' => 'klein', 'terms' => '1'])
            ->assertSessionHasErrors('package');

        $this->assertSame(Package::Medium, $company->fresh()->package);
    }

    public function test_cv_database_requires_medium_package_and_consent(): void
    {
        $visible = $this->candidate(['name' => 'Zichtbare Zoeker', 'cv_path' => 'cvs/a.pdf', 'cv_searchable' => true]);
        $this->candidate(['name' => 'Verborgen Zoeker', 'cv_path' => 'cvs/b.pdf', 'cv_searchable' => false]);

        $small = $this->employer(Company::factory()->package(Package::Small)->create());
        $this->actingAs($small)->get(route('employer.cvs.index'))->assertSee('Pakket upgraden')->assertDontSee('Zichtbare Zoeker');
        $this->actingAs($small)->get(route('employer.cvs.download', $visible))->assertForbidden();

        $medium = $this->employer(Company::factory()->package(Package::Medium)->create());
        $this->actingAs($medium)->get(route('employer.cvs.index'))->assertSee('Zichtbare Zoeker')->assertDontSee('Verborgen Zoeker');
    }

    public function test_candidates_cannot_open_employer_portal(): void
    {
        $this->actingAs($this->candidate())->get(route('employer.dashboard'))->assertRedirect(route('account.dashboard'));
        $this->actingAs($this->candidate())->get(route('admin.dashboard'))->assertRedirect(route('account.dashboard'));
    }

    public function test_employer_pages_render(): void
    {
        $vacancy = Vacancy::factory()->create();
        $employer = $this->employer($vacancy->company);

        foreach (['employer.dashboard', 'employer.vacancies.index', 'employer.vacancies.create', 'employer.applications.index', 'employer.company', 'employer.package', 'employer.cvs.index'] as $route) {
            $this->actingAs($employer)->get(route($route))->assertOk();
        }
        $this->actingAs($employer)->get(route('employer.vacancies.edit', $vacancy))->assertOk();
    }
}
