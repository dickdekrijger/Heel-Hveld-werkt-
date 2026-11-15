<?php

namespace App\Services;

use App\Enums\AlertFrequency;
use App\Mail\VacancyAlertMail;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use Illuminate\Support\Facades\Mail;

class AlertDispatcher
{
    /** Stuur direct-alerts voor één net gepubliceerde vacature. */
    public function instant(Vacancy $vacancy): int
    {
        if (! $vacancy->isLive()) {
            return 0;
        }

        $alerts = VacancyAlert::withoutGlobalScopes()
            ->where('site_id', $vacancy->site_id)
            ->whereNotNull('confirmed_at')
            ->where('frequency', AlertFrequency::Instant)
            ->where(fn ($q) => $q->whereNull('sector_id')->orWhere('sector_id', $vacancy->sector_id))
            ->get();

        foreach ($alerts as $alert) {
            Mail::to($alert->email)->queue(new VacancyAlertMail($alert, collect([$vacancy->loadMissing('company')])));
            $alert->forceFill(['last_sent_at' => now()])->save();
        }

        return $alerts->count();
    }

    /** Wekelijkse bundel: alle nieuwe vacatures sinds de vorige verzending (max. 7 dagen). */
    public function weekly(): int
    {
        $sent = 0;

        VacancyAlert::withoutGlobalScopes()->whereNotNull('confirmed_at')->where('frequency', AlertFrequency::Weekly)->with('sector')->chunkById(200, function ($alerts) use (&$sent) {
            foreach ($alerts as $alert) {
                $since = max($alert->last_sent_at ?? now()->subWeek(), $alert->created_at, now()->subWeek());

                $vacancies = Vacancy::withoutGlobalScopes()->live()
                    ->where('site_id', $alert->site_id)
                    ->with('company')
                    ->where('published_at', '>', $since)
                    ->when($alert->sector_id, fn ($q) => $q->where('sector_id', $alert->sector_id))
                    ->latest('published_at')
                    ->get();

                if ($vacancies->isEmpty()) {
                    continue;
                }

                Mail::to($alert->email)->queue(new VacancyAlertMail($alert, $vacancies));
                $alert->forceFill(['last_sent_at' => now()])->save();
                $sent++;
            }
        });

        return $sent;
    }
}
