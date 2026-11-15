<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $company = $request->user()->company;

        $applications = Application::query()
            ->whereHas('vacancy', fn ($q) => $q->where('company_id', $company->id))
            ->with('vacancy')
            ->latest();

        return view('employer.dashboard', [
            'company' => $company,
            'stats' => [
                'live' => $company->vacancies()->where('status', VacancyStatus::Published)->count(),
                'drafts' => $company->vacancies()->where('status', VacancyStatus::Draft)->count(),
                'new' => (clone $applications)->where('status', ApplicationStatus::New)->count(),
                'views' => (int) $company->vacancies()->sum('views'),
                'followers' => $company->followers()->count(),
            ],
            'recentApplications' => $applications->take(5)->get(),
            'vacancies' => $company->vacancies()->withCount('applications')->latest()->take(5)->get(),
            'checklist' => [
                'Logo toegevoegd' => (bool) $company->logo_path,
                'Over het bedrijf ingevuld' => filled($company->about),
                'Adres en postcode ingevuld' => filled($company->postcode),
                'Pakket gekozen' => $company->package !== null,
                'Eerste vacature online' => $company->vacancies()->where('status', VacancyStatus::Published)->exists(),
            ],
        ]);
    }
}
