<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Vacancy;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationStatusChanged;
use App\Notifications\NewApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_apply_with_cv(): void
    {
        Notification::fake();
        Storage::fake('local');
        $vacancy = Vacancy::factory()->create();
        $employer = $this->employer($vacancy->company);

        $this->post(route('applications.store', $vacancy), [
            'name' => 'Piet de Vries',
            'email' => 'piet@example.com',
            'motivation' => 'Ik woon om de hoek.',
            'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
            'consent' => '1',
        ])->assertRedirect(route('vacancies.show', $vacancy));

        $application = Application::sole();
        $this->assertSame('Piet de Vries', $application->name);
        Storage::disk('local')->assertExists($application->cv_path);

        Notification::assertSentOnDemand(NewApplication::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === $employer->email);
        Notification::assertSentOnDemand(ApplicationReceived::class);
    }

    public function test_consent_is_required(): void
    {
        $vacancy = Vacancy::factory()->create();

        $this->post(route('applications.store', $vacancy), ['name' => 'A', 'email' => 'a@example.com'])
            ->assertSessionHasErrors('consent');
    }

    public function test_honeypot_marks_application_as_spam_without_mailing(): void
    {
        Notification::fake();
        $vacancy = Vacancy::factory()->create();
        $this->employer($vacancy->company);

        $this->post(route('applications.store', $vacancy), [
            'name' => 'Bot', 'email' => 'bot@example.com', 'consent' => '1', 'website' => 'spam',
        ]);

        $this->assertTrue(Application::sole()->is_spam);
        Notification::assertNothingSent();
    }

    public function test_cannot_apply_to_draft(): void
    {
        $vacancy = Vacancy::factory()->draft()->create();

        $this->post(route('applications.store', $vacancy), ['name' => 'A', 'email' => 'a@example.com', 'consent' => '1'])
            ->assertNotFound();
    }

    public function test_candidate_applies_once_and_sees_it_in_account(): void
    {
        Notification::fake();
        $vacancy = Vacancy::factory()->create(['title' => 'Hovenier']);
        $user = $this->candidate();

        $payload = ['name' => $user->name, 'email' => $user->email, 'consent' => '1'];
        $this->actingAs($user)->post(route('applications.store', $vacancy), $payload);
        $this->actingAs($user)->post(route('applications.store', $vacancy), $payload);

        $this->assertSame(1, Application::count());
        $this->actingAs($user)->get(route('account.dashboard'))->assertSee('Hovenier')->assertSee('Nieuw');
    }

    public function test_employer_manages_application_status_and_candidate_is_notified(): void
    {
        Notification::fake();
        $application = Application::factory()->create();
        $employer = $this->employer($application->vacancy->company);

        $this->actingAs($employer)->get(route('employer.applications.show', $application))->assertOk();
        $this->assertSame(ApplicationStatus::Viewed, $application->fresh()->status);

        $this->actingAs($employer)->patch(route('employer.applications.update', $application), ['status' => 'invited', 'notify' => '1']);
        $this->assertSame(ApplicationStatus::Invited, $application->fresh()->status);
        Notification::assertSentOnDemand(ApplicationStatusChanged::class);
    }

    public function test_employer_cannot_see_other_companies_applications(): void
    {
        $application = Application::factory()->create();

        $this->actingAs($this->employer())
            ->get(route('employer.applications.show', $application))
            ->assertNotFound();
    }
}
