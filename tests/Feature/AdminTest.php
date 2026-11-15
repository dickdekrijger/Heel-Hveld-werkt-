<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ContactMessage;
use App\Models\ParticipationRequest;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $admin = $this->admin();
        $company = Company::factory()->create();
        Vacancy::factory()->create(['company_id' => $company->id]);
        ParticipationRequest::create(['type' => 'vrijwilligerswerk', 'name' => 'Jan', 'phone' => '06']);
        ContactMessage::create(['name' => 'Piet', 'email' => 'p@example.com', 'message' => 'Hoi']);

        foreach (['admin.dashboard', 'admin.companies.index', 'admin.vacancies.index', 'admin.participation.index', 'admin.messages.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.companies.edit', $company->id))->assertOk();
    }

    public function test_admin_can_assign_package_and_moderate(): void
    {
        $admin = $this->admin();
        $company = Company::factory()->withoutPackage()->create();
        $vacancy = Vacancy::factory()->create(['company_id' => $company->id]);

        $this->actingAs($admin)->put(route('admin.companies.update', $company->id), ['name' => $company->name, 'package' => 'op-maat', 'is_active' => '1']);
        $this->assertTrue($company->fresh()->isListed());

        $this->actingAs($admin)->patch(route('admin.vacancies.update', $vacancy->id), ['status' => 'closed']);
        $this->assertSame('closed', $vacancy->fresh()->status->value);
    }

    public function test_employer_cannot_access_admin(): void
    {
        $this->actingAs($this->employer())->get(route('admin.dashboard'))->assertRedirect(route('employer.dashboard'));
    }
}
