<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Vacancy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $followedIds = $user->followedCompanies()->pluck('companies.id');

        return view('account.dashboard', [
            'user' => $user,
            'applications' => $user->applications()->with('vacancy.company')->latest()->get(),
            'saved' => $user->savedVacancies()->with('company')->latest('saved_vacancies.created_at')->get(),
            'followed' => $user->followedCompanies()->withCount(['vacancies as live_count' => fn ($q) => $q->live()])->get(),
            'fromFollowed' => $followedIds->isEmpty() ? collect() : Vacancy::live()
                ->with('company')
                ->whereIn('company_id', $followedIds)
                ->latest('published_at')
                ->take(6)
                ->get(),
        ]);
    }
}
