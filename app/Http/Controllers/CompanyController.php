<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::listed()
            ->with('sector')
            ->withCount(['vacancies as live_count' => fn ($q) => $q->live()])
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderByDesc('live_count')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('companies.index', ['companies' => $companies]);
    }

    public function show(Request $request, Company $company): View
    {
        $user = $request->user();
        $claimable = ! $company->isListed() && $company->isClaimable();
        abort_unless($company->isListed() || $claimable || $user?->isAdmin() || $user?->company_id === $company->id, 404);

        return view('companies.show', [
            'company' => $company->load('sector'),
            'claimable' => $claimable,
            'vacancies' => $company->liveVacancies()->with('company')->latest('published_at')->get(),
            'isFollowing' => $user ? $user->followedCompanies()->whereKey($company->id)->exists() : false,
            'followers' => $company->followers()->count(),
        ]);
    }

    public function toggleFollow(Request $request, Company $company): RedirectResponse
    {
        $result = $request->user()->followedCompanies()->toggle($company->id);

        return back()->with('status', $result['attached']
            ? "Je volgt {$company->name}. Nieuwe vacatures zie je terug in je account."
            : "Je volgt {$company->name} niet meer.");
    }
}
