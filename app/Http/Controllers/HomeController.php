<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Sector;
use App\Models\Vacancy;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $sectors = Sector::query()
            ->withCount(['vacancies as live_count' => fn ($q) => $q->live()])
            ->get()
            ->where('live_count', '>', 0)
            ->sortByDesc('live_count')
            ->values();

        return view('pages.home', [
            'sectors' => $sectors,
            'latest' => Vacancy::live()->with('company')->latest('published_at')->take(6)->get(),
            'vacancyCount' => Vacancy::live()->count(),
            'companies' => Company::listed()->whereHas('vacancies', fn ($q) => $q->live())->inRandomOrder()->take(18)->get(),
            'companyCount' => Company::listed()->whereHas('vacancies', fn ($q) => $q->live())->count(),
        ]);
    }
}
