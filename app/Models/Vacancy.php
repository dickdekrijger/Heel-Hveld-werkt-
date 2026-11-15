<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\SalaryPeriod;
use App\Enums\VacancyStatus;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use App\Observers\VacancyObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

#[ObservedBy(VacancyObserver::class)]
class Vacancy extends Model
{
    use BelongsToSite, HasFactory, HasUniqueSlug, LogsActivity, SoftDeletes;

    protected $fillable = [
        'company_id', 'sector_id', 'title', 'slug', 'employment_type',
        'hours_min', 'hours_max', 'salary_min', 'salary_max', 'location',
        'postcode', 'latitude', 'longitude', 'description', 'apply_email',
        'apply_phone', 'apply_url', 'status', 'published_at', 'closes_at', 'site_id',
        'remote_possible', 'salary_period', 'video_url',
    ];

    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'status' => VacancyStatus::class,
            'salary_period' => SalaryPeriod::class,
            'remote_possible' => 'boolean',
            'published_at' => 'datetime',
            'closes_at' => 'date',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected function slugSource(): string
    {
        return $this->title;
    }

    protected function inferSiteId(): ?int
    {
        return $this->company_id ? Company::withoutGlobalScopes()->whereKey($this->company_id)->value('site_id') : null;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_vacancies')->withTimestamps();
    }

    /** Vacatures die publiek zichtbaar zijn. */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', VacancyStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('closes_at')->orWhereDate('closes_at', '>=', today()))
            ->whereHas('company', fn ($q) => $q->listed());
    }

    public function isLive(): bool
    {
        return $this->status === VacancyStatus::Published
            && $this->published_at?->isPast()
            && ($this->closes_at === null || $this->closes_at->gte(today()))
            && $this->company?->isListed();
    }

    public function hoursLabel(): ?string
    {
        if (! $this->hours_min && ! $this->hours_max) {
            return null;
        }

        if ($this->hours_min && $this->hours_max && $this->hours_min !== $this->hours_max) {
            return "{$this->hours_min}–{$this->hours_max} uur";
        }

        return ($this->hours_max ?: $this->hours_min).' uur';
    }

    public function salaryLabel(): ?string
    {
        $fmt = fn (int $v) => '€ '.Number::format($v, locale: 'nl');
        $suffix = ' '.($this->salary_period ?? SalaryPeriod::Month)->suffix();

        return match (true) {
            $this->salary_min && $this->salary_max => $fmt($this->salary_min).' – '.$fmt($this->salary_max).$suffix,
            (bool) $this->salary_min => 'vanaf '.$fmt($this->salary_min).$suffix,
            (bool) $this->salary_max => 'tot '.$fmt($this->salary_max).$suffix,
            default => null,
        };
    }

    /** Korte leeftijdsaanduiding zoals "5 dagen" of "1 week". */
    public function ageLabel(): string
    {
        $date = $this->published_at ?? $this->created_at ?? now();
        $days = (int) $date->copy()->startOfDay()->diffInDays(today());

        return match (true) {
            $days <= 0 => 'Vandaag',
            $days === 1 => 'Gisteren',
            $days < 7 => "{$days} dagen",
            $days < 14 => '1 week',
            $days < 31 => intdiv($days, 7).' weken',
            $days < 60 => '1 maand',
            default => intdiv($days, 30).' maanden',
        };
    }

    public function isNew(): bool
    {
        return $this->published_at?->gte(now()->subDays(7)) ?? false;
    }

    public function descriptionHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->description, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }

    public function excerpt(int $length = 160): string
    {
        return Str::limit(trim(preg_replace('/[#*_>\-\s]+/', ' ', (string) $this->description)), $length);
    }

    public function contactPhone(): ?string
    {
        return $this->apply_phone ?: $this->company?->phone;
    }

    public function contactEmail(): ?string
    {
        return $this->apply_email ?: $this->company?->email;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
