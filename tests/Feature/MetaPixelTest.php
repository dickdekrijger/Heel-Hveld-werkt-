<?php

namespace Tests\Feature;

use App\Jobs\SendMetaConversionEvent;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MetaPixelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hhw.meta.pixel_id' => '123456789',
            'hhw.meta.capi_token' => 'test-token',
            'hhw.meta.graph_version' => 'v24.0',
        ]);
    }

    private function withConsent(string $value = 'all'): static
    {
        return $this->withUnencryptedCookie('hhw_consent', $value);
    }

    private function registerEmployer(): void
    {
        $this->post('/werkgevers/registreren', [
            'company_name' => 'Bakkerij Voorbeeld',
            'email' => 'info@bakkerij-voorbeeld.test',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
        ])->assertRedirect(route('employer.dashboard'));
    }

    public function test_banner_shows_until_a_choice_is_made(): void
    {
        $this->get('/')->assertOk()->assertSee('id="cookie-consent" role="region"', false)
            ->assertDontSee('aria-labelledby="cookie-consent-title" hidden', false);

        $this->withConsent('necessary')->get('/')->assertOk()
            ->assertSee('aria-labelledby="cookie-consent-title" hidden', false);
    }

    public function test_consent_mode_defaults_to_denied_and_pixel_waits_for_consent(): void
    {
        $this->get('/')->assertOk()
            ->assertSee("gtag('consent', 'default'", false)
            ->assertDontSee('window.hhwLoadPixel(); // toestemming gegeven', false);

        $this->withConsent()->get('/')->assertOk()
            ->assertSee("gtag('consent', 'update', { ad_storage: 'granted'", false)
            ->assertSee('window.hhwLoadPixel(); // toestemming gegeven', false)
            ->assertSee('123456789');
    }

    public function test_nothing_loads_without_pixel_id(): void
    {
        config(['hhw.meta.pixel_id' => null]);
        Bus::fake();

        $this->withConsent()->get('/')->assertOk()->assertSee('pixelId: null', false);
        $this->withConsent()->registerEmployer();

        Bus::assertNotDispatched(SendMetaConversionEvent::class);
    }

    public function test_employer_registration_is_tracked_with_consent(): void
    {
        Bus::fake();

        $this->withConsent()->registerEmployer();

        Bus::assertDispatched(SendMetaConversionEvent::class, function (SendMetaConversionEvent $job) {
            return $job->event === 'CompleteRegistration'
                && $job->params['content_name'] === 'werkgever'
                && $job->userData['em'] === [hash('sha256', 'info@bakkerij-voorbeeld.test')]
                && ! str_contains(json_encode($job->userData), 'bakkerij-voorbeeld.test');
        });

        // Het browser-event komt op de volgende pagina, met hetzelfde event-ID.
        $eventId = Bus::dispatched(SendMetaConversionEvent::class)->first()->eventId;
        $this->withConsent()->get(route('employer.dashboard'))->assertOk()
            ->assertSee('CompleteRegistration')
            ->assertSee($eventId);
    }

    public function test_employer_registration_is_not_tracked_without_consent(): void
    {
        Bus::fake();

        $this->withConsent('necessary')->registerEmployer();
        $this->get('/')->assertDontSee('CompleteRegistration');

        Bus::assertNotDispatched(SendMetaConversionEvent::class);
    }

    public function test_application_and_vacancy_view_are_tracked(): void
    {
        Bus::fake();
        Notification::fake();
        $vacancy = Vacancy::factory()->create();
        $this->employer($vacancy->company);

        $this->withConsent()->get(route('vacancies.show', $vacancy))->assertOk()->assertSee('ViewContent');
        $this->withConsent()->post(route('applications.store', $vacancy), [
            'name' => 'Sanne Voorbeeld',
            'email' => 'sanne@voorbeeld.test',
            'consent' => '1',
        ])->assertRedirect();

        Bus::assertDispatched(SendMetaConversionEvent::class, fn ($job) => $job->event === 'ViewContent');
        Bus::assertDispatched(SendMetaConversionEvent::class, fn ($job) => $job->event === 'SubmitApplication'
            && $job->params['content_ids'] === [(string) $vacancy->id]);
    }

    public function test_conversion_api_request_is_sent_without_personal_data_in_plain_text(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        config(['hhw.meta.test_event_code' => 'TEST123']);

        (new SendMetaConversionEvent(
            event: 'CompleteRegistration',
            eventId: 'abc-123',
            params: ['site' => 'heelvoorbeeldwerkt.nl'],
            sourceUrl: 'https://heelvoorbeeldwerkt.nl/werkgevers/registreren',
            userData: ['em' => [hash('sha256', 'iemand@voorbeeld.test')]],
            eventTime: 1_800_000_000,
        ))->handle();

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_starts_with($request->url(), 'https://graph.facebook.com/v24.0/123456789/events?access_token=test-token')
                && $data['data'][0]['event_name'] === 'CompleteRegistration'
                && $data['data'][0]['event_id'] === 'abc-123'
                && $data['data'][0]['action_source'] === 'website'
                && $data['test_event_code'] === 'TEST123'
                && ! str_contains($request->body(), 'iemand@voorbeeld.test');
        });
    }

    public function test_privacy_page_explains_cookies(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Cookies en advertenties')->assertSee('Cookie-instellingen');
    }
}
