<?php

namespace Tests\Feature;

use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Enums\Role;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Notifications\ClaimLink;
use App\Notifications\ClaimPageExpiring;
use App\Notifications\CompanyInvitation;
use App\Services\CompanyCrm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClaimPagesTest extends TestCase
{
    use RefreshDatabase;

    private function prospect(array $attributes = []): Company
    {
        return Company::factory()->prospect()->create([
            'name' => 'Bakkerij Voorbeeld',
            'email' => 'info@bakkerij-voorbeeld.test',
            'phone' => '0184 123456',
            'address' => 'Dorpsstraat 1',
        ] + $attributes);
    }

    private function enableClaimPages(): Site
    {
        $site = Site::current();
        $site->update(['claimable_pages' => true]);

        return $site;
    }

    public function test_prepared_page_is_only_public_when_the_site_allows_it(): void
    {
        $company = $this->prospect();
        app(CompanyCrm::class)->prepareClaimPage($company);

        $this->get(route('companies.show', $company))->assertNotFound();

        $this->enableClaimPages();

        $this->get(route('companies.show', $company))
            ->assertOk()
            ->assertSee('doet nog niet mee', false)
            ->assertSee('over 30 dagen')
            ->assertSee('noindex', false)
            ->assertDontSee('0184 123456')
            ->assertDontSee('Dorpsstraat 1');

        // Niet in het bedrijvenoverzicht.
        $this->get(route('companies.index'))->assertDontSee('Bakkerij Voorbeeld');
    }

    public function test_page_is_not_public_when_expired_refused_or_never_prepared(): void
    {
        $this->enableClaimPages();

        $expired = $this->prospect(['claim_expires_at' => now()->subMinute()]);
        $refused = $this->prospect(['claim_expires_at' => now()->addDays(5), 'mail_refused_at' => now()]);
        $never = $this->prospect();

        foreach ([$expired, $refused, $never] as $company) {
            $this->get(route('companies.show', $company))->assertNotFound();
        }
    }

    public function test_link_request_only_goes_to_the_known_company_address(): void
    {
        Notification::fake();
        $this->enableClaimPages();
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        $this->from(route('companies.show', $company))
            ->post(route('companies.claim-link', $company))
            ->assertRedirect(route('companies.show', $company))
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'i••')); // gemaskeerd adres

        Notification::assertSentOnDemand(ClaimLink::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'info@bakkerij-voorbeeld.test');
    }

    public function test_claim_link_requires_a_valid_signature(): void
    {
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        $this->get(route('companies.claim', $company))->assertForbidden();
        $this->get($company->claimUrl().'x')->assertForbidden();
        $this->get($company->claimUrl())->assertOk()->assertSee('Neem de pagina van Bakkerij Voorbeeld over');
    }

    public function test_claiming_creates_an_account_on_the_existing_company(): void
    {
        $this->enableClaimPages();
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        $this->post($company->claimUrl(), [
            'email' => 'eigenaar@bakkerij-voorbeeld.test',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
        ])->assertRedirect(route('employer.dashboard'));

        $this->assertSame(1, Company::count(), 'Er mag geen tweede bedrijf ontstaan.');
        $user = User::where('email', 'eigenaar@bakkerij-voorbeeld.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::Employer, $user->role);
        $this->assertSame($company->id, $user->company_id);

        $company->refresh();
        $this->assertNotNull($company->claimed_at);
        $this->assertNull($company->claim_expires_at);
        $this->assertSame(CrmStatus::Agreed, $company->crm_status);
        $this->assertFalse($company->isClaimable());

        // Een tweede keer de link gebruiken kan niet meer.
        auth()->logout();
        $this->get($company->claimUrl())->assertRedirect(route('employer.login'));
    }

    public function test_claiming_with_a_package_makes_the_company_a_listed_customer(): void
    {
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        $this->post($company->claimUrl(), [
            'email' => 'eigenaar@bakkerij-voorbeeld.test',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
            'package' => Package::Medium->value,
        ])->assertSessionHasErrors('terms');

        $this->post($company->claimUrl(), [
            'email' => 'eigenaar@bakkerij-voorbeeld.test',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
            'package' => Package::Medium->value,
            'terms' => '1',
        ])->assertRedirect(route('employer.dashboard'));

        $company->refresh();
        $this->assertSame(Package::Medium, $company->package);
        $this->assertSame(CrmStatus::Customer, $company->crm_status);
        $this->assertTrue($company->isListed());
    }

    public function test_claiming_reuses_an_account_that_beheer_already_made(): void
    {
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);
        $existing = app(CompanyCrm::class)->ensureAccount($company);

        $this->post($company->claimUrl(), [
            'email' => 'info@bakkerij-voorbeeld.test',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
        ])->assertRedirect(route('employer.dashboard'));

        $this->assertSame(1, User::count());
        $this->assertAuthenticatedAs($existing->fresh());
        $this->assertTrue(auth()->validate(['email' => 'info@bakkerij-voorbeeld.test', 'password' => 'geheim1234']));
    }

    public function test_company_can_remove_its_page_and_is_not_contacted_again(): void
    {
        $this->enableClaimPages();
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        $this->get($company->removeUrl())->assertOk()->assertSee('weghalen');
        $this->assertNull($company->fresh()->mail_refused_at, 'Openen van de link (of een mailscanner) mag niets wijzigen.');

        $this->post($company->removeUrl())->assertOk()->assertSee('weggehaald');

        $company->refresh();
        $this->assertNotNull($company->mail_refused_at);
        $this->assertSame(CrmStatus::NotInterested, $company->crm_status);
        $this->get(route('companies.show', $company))->assertNotFound();
    }

    public function test_daily_run_reminds_once_and_takes_expired_pages_offline(): void
    {
        Notification::fake();
        $this->enableClaimPages();

        $soon = $this->prospect(['name' => 'Binnenkort BV', 'claim_expires_at' => now()->addDays(6)]);
        $later = $this->prospect(['name' => 'Later BV', 'claim_expires_at' => now()->addDays(20)]);
        $past = $this->prospect(['name' => 'Verlopen BV', 'claim_expires_at' => now()->subHour()]);

        $this->artisan('companies:claim-pages')->assertSuccessful();
        $this->artisan('companies:claim-pages')->assertSuccessful();

        Notification::assertSentOnDemandTimes(ClaimPageExpiring::class, 1);
        Notification::assertSentOnDemand(ClaimPageExpiring::class, function (ClaimPageExpiring $n, $channels, $notifiable) use ($soon) {
            $mail = $n->toMail($notifiable);

            return $n->company->is($soon)
                && str_contains($mail->subject, 'verdwijnt over 6 dagen')
                && str_contains(implode(' ', $mail->introLines), 'Je hebt niets besteld en zit nergens aan vast.');
        });

        $this->assertNotNull($soon->fresh()->claim_reminded_at);
        $this->assertNull($later->fresh()->claim_reminded_at);
        $this->assertNull($past->fresh()->claim_expires_at);
    }

    public function test_no_reminders_when_the_site_does_not_show_prepared_pages(): void
    {
        Notification::fake();
        $this->prospect(['claim_expires_at' => now()->addDays(3)]);

        $this->artisan('companies:claim-pages')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_prepare_option_prepares_all_prospects_of_a_site(): void
    {
        $site = Site::current();
        $prospects = Company::factory()->prospect()->count(3)->create();
        $customer = Company::factory()->create();
        $refused = Company::factory()->prospect()->create(['mail_refused_at' => now()]);

        $this->artisan('companies:claim-pages', ['--prepare' => $site->id, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Company::whereNotNull('claim_expires_at')->count());

        $this->artisan('companies:claim-pages', ['--prepare' => $site->id])->assertSuccessful();

        $prospects->each(fn (Company $company) => $this->assertTrue($company->fresh()->claim_expires_at->isFuture()));
        $this->assertNull($customer->fresh()->claim_expires_at);
        $this->assertNull($refused->fresh()->claim_expires_at);
    }

    public function test_invitation_links_straight_to_the_claim_page_when_prepared(): void
    {
        Notification::fake();
        $this->enableClaimPages();
        $company = $this->prospect(['claim_expires_at' => now()->addDays(20)]);

        app(CompanyCrm::class)->invite($company);

        Notification::assertSentOnDemand(CompanyInvitation::class, function (CompanyInvitation $n, $channels, $notifiable) {
            $mail = $n->toMail($notifiable);

            return str_contains($mail->actionUrl, '/bedrijven/bakkerij-voorbeeld/overnemen?')
                && str_contains(implode(' ', $mail->introLines), 'nergens aan vast');
        });
    }
}
