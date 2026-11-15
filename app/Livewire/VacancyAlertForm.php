<?php

namespace App\Livewire;

use App\Enums\AlertFrequency;
use App\Models\Sector;
use App\Models\Site;
use App\Models\VacancyAlert;
use App\Notifications\ConfirmVacancyAlert;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class VacancyAlertForm extends Component
{
    public string $email = '';

    public ?string $sector = null;

    public string $frequency = 'direct';

    public bool $done = false;

    public bool $confirmed = false;

    public function mount(?string $sector = null): void
    {
        $this->sector = $sector;
        $this->email = auth()->user()?->email ?? '';
    }

    public function save(): void
    {
        $data = $this->validate([
            'email' => ['required', 'email', 'max:190'],
            'sector' => ['nullable', Rule::exists('sectors', 'slug')],
            'frequency' => ['required', Rule::enum(AlertFrequency::class)],
        ], [], ['sector' => 'vakgebied', 'frequency' => 'hoe vaak']);

        $key = 'alert:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('email', 'Te veel pogingen. Probeer het over een paar minuten opnieuw.');

            return;
        }
        RateLimiter::hit($key, 600);

        $sectorId = $data['sector'] ? Sector::where('slug', $data['sector'])->value('id') : null;

        $alert = VacancyAlert::withoutGlobalScopes()->updateOrCreate(
            ['site_id' => Site::current()->id, 'email' => strtolower($data['email']), 'sector_id' => $sectorId],
            ['frequency' => $data['frequency']],
        );

        // Ingelogd met hetzelfde adres: direct bevestigd. Anders eerst een bevestigingsmail.
        if (! $alert->isConfirmed() && strcasecmp((string) auth()->user()?->email, $alert->email) === 0) {
            $alert->forceFill(['confirmed_at' => now()])->save();
        }

        if (! $alert->isConfirmed()) {
            Notification::route('mail', $alert->email)->notify(new ConfirmVacancyAlert($alert));
        }

        $this->confirmed = $alert->isConfirmed();
        $this->done = true;
    }

    public function render()
    {
        return view('livewire.vacancy-alert-form', [
            'sectors' => Sector::ordered()->get(),
            'frequencies' => AlertFrequency::cases(),
            'site' => Site::current(),
        ]);
    }
}
