<?php

namespace App\Models;

use App\Enums\ParticipationStatus;
use App\Enums\ParticipationType;
use Illuminate\Database\Eloquent\Model;

class ParticipationRequest extends Model
{
    protected $fillable = ['type', 'name', 'email', 'phone', 'hours_per_week', 'interests', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'type' => ParticipationType::class,
            'status' => ParticipationStatus::class,
        ];
    }
}
