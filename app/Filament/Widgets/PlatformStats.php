<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $n = fn ($v) => Number::format($v, locale: 'nl');
        $week = now()->subWeek();
        $applications = Application::where('is_spam', false)->where('created_at', '>=', now()->subDays(30));

        return [
            Stat::make('Actieve vacatures', $n(Vacancy::live()->count()))
                ->description($n(Vacancy::live()->where('published_at', '>=', $week)->count()).' nieuwe deze week'),
            Stat::make('Sollicitaties (30 dagen)', $n((clone $applications)->count()))
                ->description($n(Application::where('is_spam', false)->where('status', ApplicationStatus::New)->count()).' wachten op reactie'),
            Stat::make('Werkzoekenden', $n(User::where('role', Role::Candidate)->count()))
                ->description($n(User::where('role', Role::Candidate)->where('created_at', '>=', $week)->count()).' nieuwe registraties deze week'),
            Stat::make('Bedrijven', $n(Company::count()))
                ->description($n(Company::where('is_verified', false)->count()).' wachten op verificatie'),
        ];
    }
}
