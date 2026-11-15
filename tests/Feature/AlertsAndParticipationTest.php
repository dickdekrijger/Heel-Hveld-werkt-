<?php

namespace Tests\Feature;

use App\Enums\ParticipationStatus;
use App\Livewire\VacancyAlertForm;
use App\Mail\VacancyAlertMail;
use App\Models\ParticipationOffer;
use App\Models\ParticipationRequest;
use App\Models\Sector;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use App\Notifications\ConfirmVacancyAlert;
use App\Notifications\ParticipationOfferReceived;
use App\Notifications\ParticipationRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AlertsAndParticipationTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_create_alert_and_must_confirm_it(): void
    {
        Notification::fake();
        Sector::create(['name' => 'Zorg & Welzijn', 'slug' => 'zorg-welzijn']);

        Livewire::test(VacancyAlertForm::class)
            ->set('email', 'Zoeker@Example.com')
            ->set('sector', 'zorg-welzijn')
            ->set('frequency', 'wekelijks')
            ->call('save')
            ->assertSet('done', true);

        $alert = VacancyAlert::sole();
        $this->assertSame('zoeker@example.com', $alert->email);
        $this->assertSame('zorg-welzijn', $alert->sector->slug);
        $this->assertFalse($alert->isConfirmed());
        Notification::assertSentOnDemand(ConfirmVacancyAlert::class);

        $this->get(route('alerts.confirm', $alert->token))->assertOk()->assertSee('alert staat aan');
        $this->assertTrue($alert->fresh()->isConfirmed());
    }

    public function test_unconfirmed_alerts_get_no_vacancies(): void
    {
        Mail::fake();
        $vacancy = Vacancy::factory()->draft()->create();
        VacancyAlert::create(['email' => 'nog-niet@example.com', 'frequency' => 'direct']);

        $vacancy->update(['status' => 'published']);

        Mail::assertNothingQueued();
    }

    public function test_instant_alert_is_sent_when_vacancy_is_published(): void
    {
        Mail::fake();
        $vacancy = Vacancy::factory()->draft()->create();
        VacancyAlert::create(['email' => 'match@example.com', 'sector_id' => $vacancy->sector_id, 'frequency' => 'direct', 'confirmed_at' => now()]);
        VacancyAlert::create(['email' => 'all@example.com', 'sector_id' => null, 'frequency' => 'direct', 'confirmed_at' => now()]);
        VacancyAlert::create(['email' => 'other@example.com', 'sector_id' => Sector::factory()->create()->id, 'frequency' => 'direct', 'confirmed_at' => now()]);
        VacancyAlert::create(['email' => 'weekly@example.com', 'sector_id' => null, 'frequency' => 'wekelijks', 'confirmed_at' => now()]);

        $vacancy->update(['status' => 'published']);

        Mail::assertQueued(VacancyAlertMail::class, 2);
        Mail::assertQueued(VacancyAlertMail::class, fn ($m) => $m->hasTo('match@example.com'));
        Mail::assertNotQueued(VacancyAlertMail::class, fn ($m) => $m->hasTo('other@example.com'));
    }

    public function test_weekly_alert_bundles_new_vacancies(): void
    {
        Mail::fake();
        $alert = VacancyAlert::create(['email' => 'week@example.com', 'frequency' => 'wekelijks', 'confirmed_at' => now()]);
        $alert->forceFill(['created_at' => now()->subWeeks(2)])->save();
        Vacancy::factory()->count(2)->create(['published_at' => now()->subDays(2)]);
        Vacancy::factory()->create(['published_at' => now()->subDays(20)]);

        $this->artisan('alerts:weekly')->assertSuccessful();

        Mail::assertQueued(VacancyAlertMail::class, fn ($m) => $m->vacancies->count() === 2);
        $this->assertNotNull($alert->fresh()->last_sent_at);
    }

    public function test_unsubscribe_removes_alert(): void
    {
        $alert = VacancyAlert::create(['email' => 'weg@example.com', 'frequency' => 'direct']);

        $this->get(route('alerts.unsubscribe', $alert->token))->assertOk()->assertSee('alert staat uit');
        $this->assertModelMissing($alert);
    }

    public function test_participation_request_goes_to_municipality(): void
    {
        Notification::fake();

        $this->post(route('participate.store'), [
            'type' => 'werkervaringsplek',
            'name' => 'Kees',
            'phone' => '0612345678',
            'interests' => 'Ik kan goed met hout werken.',
        ])->assertSessionHas('participation_sent');

        $this->assertSame(ParticipationStatus::New, ParticipationRequest::sole()->status);
        Notification::assertSentOnDemand(ParticipationRequested::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === config('hhw.municipality_email'));
    }

    public function test_participation_requires_phone_or_email(): void
    {
        $this->post(route('participate.store'), ['type' => 'vrijwilligerswerk', 'name' => 'Kees'])
            ->assertSessionHasErrors(['phone', 'email'], null, 'participation');
    }

    public function test_offered_place_is_stored_and_forwarded(): void
    {
        Notification::fake();

        $this->post(route('contact.store'), [
            'type' => 'vrijwilligerswerk',
            'name' => 'Wilma de Groot',
            'organisation' => 'Voetbalvereniging',
            'email' => 'vv@example.com',
            'message' => 'Wij hebben een plek voor een vrijwilliger.',
        ])->assertSessionHas('contact_sent');

        $offer = ParticipationOffer::sole();
        $this->assertSame('vrijwilligerswerk', $offer->type->value);
        $this->assertSame('new', $offer->status->value);
        Notification::assertSentOnDemand(ParticipationOfferReceived::class);
    }

    public function test_close_expired_command(): void
    {
        $vacancy = Vacancy::factory()->create(['closes_at' => now()->subDays(2)]);

        $this->artisan('vacancies:close-expired')->assertSuccessful();

        $this->assertSame('closed', $vacancy->fresh()->status->value);
    }
}
