<?php

namespace App\Models;

use App\Enums\CompanyOrigin;
use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Enums\VacancyStatus;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Company extends Model
{
    use BelongsToSite, HasFactory, HasUniqueSlug, LogsActivity, SoftDeletes;

    /** Zo lang staat een klaargezette pagina online voordat hij verdwijnt. */
    public const CLAIM_DAYS = 30;

    /** Zoveel dagen voor het verdwijnen krijgt het bedrijf één herinnering. */
    public const CLAIM_REMIND_DAYS = 7;

    /** Zo lang werkt een link om de pagina over te nemen of weg te halen. */
    public const CLAIM_LINK_DAYS = 60;

    /** Gelijk aan de standaardwaarde in de database, zodat ook een net aangemaakt model klopt. */
    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'name', 'slug', 'sector_id', 'kvk_number', 'email', 'phone', 'website',
        'address', 'postcode', 'city', 'latitude', 'longitude', 'about',
        'logo_path', 'package', 'package_started_at', 'is_active', 'site_id', 'crm_status', 'origin',
        'is_verified', 'is_free', 'invited_at', 'mail_refused_at', 'last_mailed_at', 'billing_street',
        'billing_postcode', 'billing_city', 'invoice_email', 'board_position', 'jortt_customer_id',
        'claim_expires_at', 'claim_reminded_at', 'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'package' => Package::class,
            'package_started_at' => 'datetime',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'is_free' => 'boolean',
            'crm_status' => CrmStatus::class,
            'origin' => CompanyOrigin::class,
            'invited_at' => 'datetime',
            'mail_refused_at' => 'datetime',
            'last_mailed_at' => 'datetime',
            'claim_expires_at' => 'datetime',
            'claim_reminded_at' => 'datetime',
            'claimed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Verhuist een bedrijf naar een andere site, dan gaan vacatures en sollicitaties mee.
        static::updated(function (Company $company) {
            if (! $company->wasChanged('site_id')) {
                return;
            }
            $vacancyIds = Vacancy::withoutGlobalScopes()->withTrashed()->where('company_id', $company->id)->pluck('id');
            Vacancy::withoutGlobalScopes()->whereKey($vacancyIds)->update(['site_id' => $company->site_id]);
            Application::withoutGlobalScopes()->whereIn('vacancy_id', $vacancyIds)->update(['site_id' => $company->site_id]);
        });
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

    /** Een bedrijfspagina staat online als het bedrijf geverifieerd is en een pakket heeft. */
    public function scopeListed(Builder $query): void
    {
        $query->where('companies.is_active', true)
            ->where('companies.is_verified', true)
            ->whereNotNull('companies.package');
    }

    public function isListed(): bool
    {
        return $this->is_active && $this->is_verified && $this->package !== null && ! $this->trashed();
    }

    /**
     * Klaargezette pagina: door ons gemaakt, nog zonder pakket, tijdelijk online
     * zolang de site dit toestaat. Toont alleen naam, plaats, sector en website.
     */
    public function scopeClaimable(Builder $query): void
    {
        $query->where('companies.is_active', true)
            ->whereNull('companies.package')
            ->whereNull('companies.claimed_at')
            ->whereNull('companies.mail_refused_at')
            ->where('companies.claim_expires_at', '>', now())
            ->whereIn('companies.site_id', Site::query()->select('id')->where('claimable_pages', true));
    }

    public function isClaimable(): bool
    {
        return $this->is_active
            && $this->package === null
            && $this->claimed_at === null
            && $this->mail_refused_at === null
            && $this->claim_expires_at?->isFuture()
            && $this->site?->claimable_pages
            && ! $this->trashed();
    }

    /** Hele dagen tot de klaargezette pagina verdwijnt (minimaal 1 zolang hij online staat). */
    public function claimDaysLeft(): int
    {
        return $this->claim_expires_at ? max(1, (int) today()->diffInDays($this->claim_expires_at->copy()->startOfDay(), false)) : 0;
    }

    /** Persoonlijke link om de pagina over te nemen (account maken), op het domein van de eigen site. */
    public function claimUrl(): string
    {
        return $this->signedSiteUrl('companies.claim');
    }

    /** Persoonlijke link om de klaargezette pagina weg te halen. */
    public function removeUrl(): string
    {
        return $this->signedSiteUrl('companies.remove');
    }

    private function signedSiteUrl(string $route): string
    {
        $path = URL::temporarySignedRoute($route, now()->addDays(self::CLAIM_LINK_DAYS), ['company' => $this->slug], absolute: false);

        return ($this->site ?? Site::current())->url($path);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function participationOffers(): HasMany
    {
        return $this->hasMany(ParticipationOffer::class);
    }

    public function hasAccount(): bool
    {
        return $this->users()->exists();
    }

    public function billingEmail(): ?string
    {
        return $this->invoice_email ?: $this->email;
    }

    /** Mag er gemaild worden (niet afgemeld/geweigerd)? */
    public function canBeMailed(): bool
    {
        return filled($this->email) && $this->mail_refused_at === null;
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
