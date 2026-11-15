<?php

namespace App\Models;

use App\Enums\ParticipationStatus;
use App\Enums\ParticipationType;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipationRequest extends Model
{
    use BelongsToSite;

    protected $fillable = ['type', 'name', 'email', 'phone', 'hours_per_week', 'interests', 'status', 'notes', 'site_id', 'user_id'];

    protected function casts(): array
    {
        return [
            'type' => ParticipationType::class,
            'status' => ParticipationStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
