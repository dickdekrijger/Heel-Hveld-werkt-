<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\ParticipationRequest;
use App\Models\Vacancy;
use Illuminate\Support\Facades\Cache;

class Stats
{
    /** Aangenomen sollicitanten + gematchte meedoen-aanvragen + historie van het vorige platform. */
    public static function matches(): int
    {
        return Application::where('status', ApplicationStatus::Hired)->count()
            + ParticipationRequest::where('status', ParticipationStatus::Matched)->count()
            + (int) config('hhw.matches_offset');
    }

    /** @return array{vacancies: int, companies: int, matches: int} */
    public static function public(): array
    {
        return Cache::remember('hhw.public-stats', now()->addMinutes(10), fn () => [
            'vacancies' => Vacancy::live()->count(),
            'companies' => Company::listed()->count(),
            'matches' => self::matches(),
        ]);
    }
}
