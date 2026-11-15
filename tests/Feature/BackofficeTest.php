<?php

namespace Tests\Feature;

use App\Enums\CrmStatus;
use App\Filament\Pages\FollowUpBoard;
use App\Filament\Resources;
use App\Filament\Widgets\ActivityChart;
use App\Filament\Widgets\ApplicationsByStatusChart;
use App\Filament\Widgets\PlatformStats;
use App\Filament\Widgets\RevenueStats;
use App\Filament\Widgets\VacanciesBySectorChart;
use App\Models\Activity;
use App\Models\Application;
use App\Models\Company;
use App\Models\ParticipationOffer;
use App\Models\ParticipationRequest;
use App\Models\Site;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use App\Services\InvoiceService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class BackofficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_backoffice(): void
    {
        $this->get('/beheer')->assertRedirect('/beheer/login');
        $this->actingAs($this->candidate())->get('/beheer')->assertForbidden();
        $this->actingAs($this->employer())->get('/beheer')->assertForbidden();
        $this->actingAs($this->admin())->get('/beheer')->assertOk()->assertSee('Dashboard');
    }

    public function test_every_backoffice_page_renders(): void
    {
        $this->actingAs($this->admin());
        $vacancy = Vacancy::factory()->create();
        $application = Application::factory()->create(['vacancy_id' => $vacancy->id]);
        $invoice = app(InvoiceService::class)->annual($vacancy->company, $vacancy->company->package);
        ParticipationRequest::create(['type' => 'vrijwilligerswerk', 'name' => 'Jan', 'phone' => '06']);
        $offer = ParticipationOffer::create(['name' => 'Wilma', 'email' => 'w@example.com', 'message' => 'Plek']);
        VacancyAlert::create(['email' => 'a@example.com', 'frequency' => 'direct']);

        $urls = [
            '/beheer', '/beheer/companies', '/beheer/companies/create', "/beheer/companies/{$vacancy->company->slug}/edit",
            '/beheer/vacancies', '/beheer/vacancies/create', "/beheer/vacancies/{$vacancy->slug}/edit",
            '/beheer/applications', "/beheer/applications/{$application->id}/edit",
            '/beheer/users', '/beheer/users/create', '/beheer/vacancy-alerts',
            '/beheer/participation-requests', '/beheer/participation-offers', "/beheer/participation-offers/{$offer->id}/edit",
            '/beheer/opvolgbord', '/beheer/invoices', "/beheer/invoices/{$invoice->id}/edit",
            '/beheer/activities', '/beheer/activities/'.Activity::first()->id,
            '/beheer/sectors', '/beheer/sites', '/beheer/sites/'.Site::default()->id.'/edit',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_follow_up_board_moves_cards_and_requires_onboarding_for_customers(): void
    {
        $this->actingAs($this->admin());
        $company = Company::factory()->prospect()->create(['name' => 'Bakkerij Bol']);

        Livewire::test(FollowUpBoard::class)
            ->assertSee('Bakkerij Bol')
            ->call('move', $company->id, CrmStatus::Called->value);
        $this->assertSame(CrmStatus::Called, $company->fresh()->crm_status);
        $this->assertTrue(Activity::where('event', 'status')->exists());

        Livewire::test(FollowUpBoard::class)
            ->call('move', $company->id, CrmStatus::Customer->value)
            ->assertActionMounted('onboard')
            ->setActionData(['package' => 'klein', 'start' => today()->toDateString(), 'free' => false, 'send' => false])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $company->refresh();
        $this->assertSame(CrmStatus::Customer, $company->crm_status);
        $this->assertSame(1, $company->invoices()->count());
    }

    public function test_company_edit_can_set_employer_password(): void
    {
        $this->actingAs($this->admin());
        $company = Company::factory()->create(['email' => 'baas@bedrijf.example']);

        Livewire::test(Resources\Companies\Pages\EditCompany::class, ['record' => $company->getRouteKey()])
            ->fillForm(['account_password' => 'nieuwgeheim123'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->post(route('employer.login'), ['email' => 'baas@bedrijf.example', 'password' => 'nieuwgeheim123']);
        $this->assertAuthenticated();
    }

    public function test_invoice_send_action_finalizes_and_mails(): void
    {
        Mail::fake();
        $this->actingAs($this->admin());
        $company = Company::factory()->create();
        $invoice = app(InvoiceService::class)->annual($company, $company->package);

        Livewire::test(Resources\Invoices\Pages\ListInvoices::class)
            ->callAction(TestAction::make('send')->table($invoice));

        $this->assertNotNull($invoice->fresh()->number);
        $this->assertNotNull($invoice->fresh()->mailed_at);
    }

    public function test_spam_is_hidden_by_default(): void
    {
        $this->actingAs($this->admin());
        $real = Application::factory()->create(['name' => 'Echte Kandidaat']);
        $spam = Application::factory()->create(['name' => 'Spammer', 'is_spam' => true]);

        Livewire::test(Resources\Applications\Pages\ListApplications::class)
            ->assertCanSeeTableRecords([$real])
            ->assertCanNotSeeTableRecords([$spam]);
    }

    public function test_dashboard_widgets_render(): void
    {
        $this->actingAs($this->admin());
        $company = Company::factory()->create();
        app(InvoiceService::class)->finalize(app(InvoiceService::class)->annual($company, $company->package));
        Application::factory()->create();

        foreach ([
            RevenueStats::class,
            PlatformStats::class,
            ActivityChart::class,
            ApplicationsByStatusChart::class,
            VacanciesBySectorChart::class,
        ] as $widget) {
            Livewire::test($widget)->assertOk();
        }

        Livewire::test(RevenueStats::class)->assertSee('856,68');
        Livewire::test(ActivityChart::class)->set('filter', '365')->assertOk();
    }
}
