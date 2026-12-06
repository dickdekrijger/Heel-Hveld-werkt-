<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/** Logboek: wie deed wat, waarover en vanaf welk apparaat. */
class Activity extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = [
        'aangemaakt' => 'Aangemaakt',
        'bijgewerkt' => 'Bijgewerkt',
        'verwijderd' => 'Verwijderd',
        'hersteld' => 'Hersteld',
        'ingelogd' => 'Ingelogd',
        'gemaild' => 'Gemaild',
        'status' => 'Status gewijzigd',
        'pakket' => 'Pakket gewijzigd',
        'gefactureerd' => 'Gefactureerd',
        'klaargezet' => 'Pagina klaargezet',
        'overgenomen' => 'Pagina overgenomen',
    ];

    protected $fillable = ['causer_id', 'event', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address', 'user_agent', 'created_at'];

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    public function causer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'causer_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScopes();
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? Str::headline($this->event);
    }

    public function subjectTypeLabel(): string
    {
        return match ($this->subject_type) {
            Company::class => 'Bedrijf',
            Vacancy::class => 'Vacature',
            Invoice::class => 'Factuur',
            User::class => 'Gebruiker',
            Application::class => 'Sollicitatie',
            Site::class => 'Site',
            default => $this->subject_type ? class_basename($this->subject_type) : '–',
        };
    }

    /** Simpele apparaatomschrijving uit de user agent. */
    public function device(): string
    {
        $ua = (string) $this->user_agent;
        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Onbekend',
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => '',
        };

        return trim("{$browser} op {$os}", ' op');
    }

    public static function record(string $event, ?Model $subject = null, ?string $description = null, array $properties = []): self
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return static::create([
            'causer_id' => auth()->id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'created_at' => now(),
        ]);
    }
}
