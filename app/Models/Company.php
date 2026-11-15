<?php

namespace App\Models;

use App\Enums\Package;
use App\Enums\VacancyStatus;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, HasUniqueSlug;

    protected $fillable = [
        'name', 'slug', 'sector_id', 'kvk_number', 'email', 'phone', 'website',
        'address', 'postcode', 'city', 'latitude', 'longitude', 'about',
        'logo_path', 'package', 'package_started_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'package' => Package::class,
            'package_started_at' => 'datetime',
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected function slugSource(): string
    {
        return $this->name;
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_followers')->withTimestamps();
    }

    /** Een bedrijfspagina staat online zodra er een pakket gekozen is. */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('package');
    }

    public function isListed(): bool
    {
        return $this->is_active && $this->package !== null;
    }

    public function liveVacancies(): HasMany
    {
        return $this->vacancies()->live();
    }

    /** Aantal betaalde vacatures dat nu online staat (stages en vrijwilligerswerk tellen niet mee). */
    public function paidLiveCount(?int $exceptVacancyId = null): int
    {
        return $this->vacancies()
            ->where('status', VacancyStatus::Published)
            ->whereNotIn('employment_type', ['stage', 'vrijwilliger'])
            ->when($exceptVacancyId, fn ($q) => $q->whereKeyNot($exceptVacancyId))
            ->count();
    }

    public function canPublishPaidVacancy(?int $exceptVacancyId = null): bool
    {
        if ($this->package === null) {
            return false;
        }

        $limit = $this->package->limit();

        return $limit === null || $this->paidLiveCount($exceptVacancyId) < $limit;
    }

    public function hasCvDatabase(): bool
    {
        return $this->package?->hasCvDatabase() ?? false;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function initials(): string
    {
        $words = collect(preg_split('/\s+/', preg_replace('/\b(B\.?V\.?|BV|N\.?V\.?)\b/i', '', $this->name)))
            ->filter()
            ->take(2);

        return Str::upper($words->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    public function excerpt(int $length = 140): string
    {
        return Str::limit(strip_tags((string) $this->about), $length);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
