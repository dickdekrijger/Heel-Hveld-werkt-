<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Enums\ParticipationType;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Een organisatie of werkgever die een vrijwilligers-, werkervarings- of participatieplek aanbiedt. */
class ParticipationOffer extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'company_id', 'name', 'organisation', 'email', 'message', 'type', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'type' => ParticipationType::class,
            'status' => OfferStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
