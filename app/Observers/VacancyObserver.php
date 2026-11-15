<?php

namespace App\Observers;

use App\Enums\VacancyStatus;
use App\Models\Vacancy;
use App\Services\AlertDispatcher;

class VacancyObserver
{
    public function saving(Vacancy $vacancy): void
    {
        if ($vacancy->status === VacancyStatus::Published && $vacancy->published_at === null) {
            $vacancy->published_at = now();
        }

        // Neem de locatie van het bedrijf over als de vacature zelf geen coördinaten heeft.
        if ($vacancy->latitude === null && $vacancy->company) {
            $vacancy->latitude = $vacancy->company->latitude;
            $vacancy->longitude = $vacancy->company->longitude;
        }
    }

    public function saved(Vacancy $vacancy): void
    {
        if ($vacancy->wasChanged('status') || $vacancy->wasRecentlyCreated) {
            if ($vacancy->status === VacancyStatus::Published) {
                app(AlertDispatcher::class)->instant($vacancy);
            }
        }
    }
}
