<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\LogsActivity;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'company_id', 'phone',
        'postcode', 'city', 'headline', 'about', 'cv_path', 'cv_searchable',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'cv_searchable' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function participationRequests(): HasMany
    {
        return $this->hasMany(ParticipationRequest::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedVacancies(): BelongsToMany
    {
        return $this->belongsToMany(Vacancy::class, 'saved_vacancies')->withTimestamps();
    }

    public function followedCompanies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_followers')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isEmployer(): bool
    {
        return $this->role === Role::Employer;
    }

    public function isCandidate(): bool
    {
        return $this->role === Role::Candidate;
    }

    public function firstName(): string
    {
        return strtok($this->name, ' ') ?: $this->name;
    }

    /** Toegang tot het Filament-beheer (/beheer). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            Role::Admin => url('/beheer'),
            Role::Employer => route('employer.dashboard'),
            default => route('account.dashboard'),
        };
    }
}
