<?php

namespace App\Livewire;

use App\Enums\AlertFrequency;
use App\Models\Sector;
use App\Models\VacancyAlert;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class VacancyAlertForm extends Component
{
    public string $email = '';

    public ?string $sector = null;

    public string $frequency = 'direct';

    public bool $done = false;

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

        VacancyAlert::updateOrCreate(
            ['email' => strtolower($data['email']), 'sector_id' => $sectorId],
            ['frequency' => $data['frequency']],
        );

        $this->done = true;
    }

    public function render()
    {
        return view('livewire.vacancy-alert-form', [
            'sectors' => Sector::ordered()->get(),
            'frequencies' => AlertFrequency::cases(),
        ]);
    }
}
