<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Company;
use App\Models\ContactMessage;
use App\Models\ParticipationRequest;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use App\Support\Stats;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Vacatures online' => Vacancy::live()->count(),
                'Bedrijven met pakket' => Company::listed()->count(),
                'Bedrijven zonder pakket' => Company::whereNull('package')->count(),
                'Werkzoekenden' => User::where('role', Role::Candidate)->count(),
                'Sollicitaties (30 dagen)' => Application::where('created_at', '>=', now()->subDays(30))->count(),
                'Aangenomen (totaal)' => Application::where('status', ApplicationStatus::Hired)->count(),
                'Matches sinds de start' => Stats::matches(),
                'Actieve vacature-alerts' => VacancyAlert::count(),
            ],
            'openParticipation' => ParticipationRequest::where('status', ParticipationStatus::New)->count(),
            'openMessages' => ContactMessage::whereNull('handled_at')->count(),
            'newCompanies' => Company::latest()->take(5)->get(),
            'recentVacancies' => Vacancy::with('company')->latest()->take(8)->get(),
        ]);
    }
}
