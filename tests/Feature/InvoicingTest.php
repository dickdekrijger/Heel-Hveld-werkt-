<?php

namespace Tests\Feature;

use App\Enums\CrmStatus;
use App\Enums\EmploymentType;
use App\Enums\InvoiceStatus;
use App\Enums\Package;
use App\Enums\VacancyStatus;
use App\Mail\InvoiceMail;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Site;
use App\Models\Vacancy;
use App\Notifications\CompanyInvitation;
use App\Services\CompanyCrm;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvoicingTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_makes_customer_with_annual_invoice(): void
    {
        Mail::fake();
        $company = Company::factory()->prospect()->create(['email' => 'info@bakker.example']);

        $invoice = app(CompanyCrm::class)->makeCustomer($company, Package::Medium);

        $company->refresh();
        $this->assertSame(CrmStatus::Customer, $company->crm_status);
        $this->assertTrue($company->isListed());
        $this->assertTrue($company->hasAccount());

        $this->assertSame(today()->format('Ym').'-001', $invoice->number);
        $this->assertSame(InvoiceStatus::Open, $invoice->status);
        $this->assertEquals(1908.00, (float) $invoice->subtotal);   // 12 × € 159
        $this->assertEquals(2308.68, (float) $invoice->total);      // incl. 21% btw
        Mail::assertSent(InvoiceMail::class, fn ($m) => $m->hasTo('info@bakker.example'));
    }

    public function test_free_companies_are_not_invoiced(): void
    {
        $company = Company::factory()->prospect()->create();

        $this->assertNull(app(CompanyCrm::class)->makeCustomer($company, Package::Small, free: true));
        $this->assertSame(0, Invoice::count());
    }

    public function test_numbering_credit_note_and_pdf(): void
    {
        Mail::fake();
        $service = app(InvoiceService::class);
        $company = Company::factory()->create();

        $first = $service->finalize($service->annual($company, Package::Small));
        $second = $service->finalize($service->annual($company, Package::Small));
        $this->assertSame(today()->format('Ym').'-002', $second->number);
        $this->assertEquals(856.68, (float) $first->total);

        $credit = $service->credit($first);
        $this->assertSame(InvoiceStatus::Concept, $credit->status);
        $this->assertEquals(-856.68, (float) $credit->total);

        $service->finalize($credit);
        $this->assertSame(InvoiceStatus::Credited, $first->fresh()->status);

        $this->assertStringStartsWith('%PDF', $service->pdf($first->fresh()));
    }

    public function test_overdue_invoices_get_one_reminder_per_week(): void
    {
        Mail::fake();
        $service = app(InvoiceService::class);
        $invoice = $service->finalize($service->annual(Company::factory()->create(), Package::Small));
        $invoice->forceFill(['due_date' => today()->subDay()])->save();

        $this->assertSame(1, $service->remindOverdue());
        $this->assertSame(0, $service->remindOverdue());
        Mail::assertSent(InvoiceMail::class, fn ($m) => $m->reminder);
    }

    public function test_downgrade_moves_newest_paid_vacancies_back_to_draft(): void
    {
        $company = Company::factory()->package(Package::Medium)->create();
        Vacancy::factory()->count(4)->sequence(fn ($s) => ['published_at' => now()->subDays(10 - $s->index)])->create(['company_id' => $company->id]);
        Vacancy::factory()->type(EmploymentType::Internship)->create(['company_id' => $company->id]);

        $result = app(CompanyCrm::class)->changePackage($company, Package::Small);

        $this->assertSame(2, $result['unpublished']);
        $this->assertSame(3, $company->vacancies()->where('status', VacancyStatus::Published)->count()); // 2 betaald + stage
    }

    public function test_upgrade_creates_prorated_concept_invoice(): void
    {
        $service = app(InvoiceService::class);
        $company = Company::factory()->package(Package::Small)->create();
        $service->finalize($service->annual($company, Package::Small));

        $result = app(CompanyCrm::class)->changePackage($company, Package::Medium);

        $this->assertNotNull($result['invoice']);
        $this->assertSame(InvoiceStatus::Concept, $result['invoice']->status);
        $this->assertEquals(100, $result['invoice']->lines->first()->unit_price); // 159 - 59
    }

    public function test_move_company_to_other_site_moves_vacancies(): void
    {
        $vacancy = Vacancy::factory()->create();
        $other = Site::factory()->create();

        app(CompanyCrm::class)->moveToSite($vacancy->company, $other);

        $this->assertSame($other->id, $vacancy->fresh()->site_id);

        // Ook via het gewone formulier (site_id direct wijzigen).
        $vacancy->company->update(['site_id' => Site::default()->id]);
        $this->assertSame(Site::default()->id, $vacancy->fresh()->site_id);
    }

    public function test_invitation_and_opt_out(): void
    {
        Notification::fake();
        $company = Company::factory()->prospect()->create(['email' => 'info@prospect.example']);

        app(CompanyCrm::class)->invite($company);
        $this->assertSame(CrmStatus::Mailed, $company->fresh()->crm_status);
        Notification::assertSentOnDemand(CompanyInvitation::class);

        $this->get(URL::signedRoute('employer.opt-out', ['company' => $company->id]))->assertOk();
        $this->assertNotNull($company->fresh()->mail_refused_at);
        $this->assertFalse($company->fresh()->canBeMailed());
    }
}
