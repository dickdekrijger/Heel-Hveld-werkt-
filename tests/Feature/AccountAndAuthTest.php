<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_register_and_login(): void
    {
        $this->post(route('register'), [
            'name' => 'Anna Bos',
            'email' => 'anna@example.com',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertSame(Role::Candidate, User::sole()->role);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'anna@example.com', 'password' => 'geheim1234'])
            ->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->candidate();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'fout'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_employer_login_redirects_to_portal(): void
    {
        $employer = $this->employer();

        $this->post(route('employer.login'), ['email' => $employer->email, 'password' => 'password'])
            ->assertRedirect(route('employer.dashboard'));
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = $this->candidate();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $this->post(route('password.update'), [
                'token' => $n->token,
                'email' => $user->email,
                'password' => 'nieuwwachtwoord',
                'password_confirmation' => 'nieuwwachtwoord',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->post(route('login'), ['email' => $user->email, 'password' => 'nieuwwachtwoord']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_save_and_follow(): void
    {
        $user = $this->candidate();
        $vacancy = Vacancy::factory()->create(['title' => 'Bewaarde baan']);
        $company = Company::factory()->create(['name' => 'Gevolgd BV']);

        $this->actingAs($user)->post(route('vacancies.save', $vacancy));
        $this->actingAs($user)->post(route('companies.follow', $company));

        $this->actingAs($user)->get(route('account.dashboard'))->assertSee('Bewaarde baan')->assertSee('Gevolgd BV');

        $this->actingAs($user)->post(route('vacancies.save', $vacancy));
        $this->assertSame(0, $user->savedVacancies()->count());
    }

    public function test_candidate_can_update_profile_and_delete_account(): void
    {
        $user = $this->candidate();

        $this->actingAs($user)->put(route('account.profile.update'), [
            'name' => 'Nieuwe Naam', 'email' => $user->email, 'headline' => 'Lasser', 'cv_searchable' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Lasser', $user->fresh()->headline);

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'password']);
        $this->assertModelMissing($user);
        $this->assertGuest();
    }
}
