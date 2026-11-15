<?php

namespace App\Models;

use App\Enums\AlertFrequency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VacancyAlert extends Model
{
    protected $fillable = ['email', 'sector_id', 'frequency', 'token', 'last_sent_at'];

    protected function casts(): array
    {
        return [
            'frequency' => AlertFrequency::class,
            'last_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VacancyAlert $alert) {
            $alert->token ??= Str::random(48);
        });
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }
}
