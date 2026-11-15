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

        // Vacatures horen bij de site van hun bedrijf.
        if ($vacancy->isDirty('company_id') || $vacancy->site_id === null) {
            $vacancy->site_id = $vacancy->company()->withoutGlobalScopes()->value('site_id') ?? $vacancy->site_id;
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
