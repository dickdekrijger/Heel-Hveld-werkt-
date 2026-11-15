<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Package;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.companies.index', [
            'companies' => Company::query()
                ->with('sector')
                ->withCount(['vacancies', 'vacancies as live_count' => fn ($q) => $q->live()])
                ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
                ->when($request->query('pakket') === 'geen', fn ($q) => $q->whereNull('package'))
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', [
            'company' => $company->load('users'),
            'sectors' => Sector::ordered()->get(),
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'package' => ['nullable', Rule::enum(Package::class)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        if (filled($data['package']) && ! $company->package_started_at) {
            $data['package_started_at'] = now();
        }
        $data['package'] = $data['package'] ?: null;

        $company->update($data);

        return back()->with('status', 'Bedrijf bijgewerkt.');
    }
}
