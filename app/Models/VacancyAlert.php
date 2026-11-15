<?php

namespace App\Models;

use App\Enums\AlertFrequency;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VacancyAlert extends Model
{
    use BelongsToSite;

    protected $fillable = ['email', 'sector_id', 'frequency', 'token', 'last_sent_at', 'site_id', 'confirmed_at'];

    protected function casts(): array
    {
        return [
            'frequency' => AlertFrequency::class,
            'last_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VacancyAlert $alert) {
            $alert->token ??= Str::random(48);
        });
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }
}
