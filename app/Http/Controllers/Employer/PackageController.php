<?php

namespace App\Http\Controllers\Employer;

use App\Enums\Package;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function edit(Request $request): View
    {
        return view('employer.package', ['company' => $request->user()->company]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $request->user()->company;
        $data = $request->validate([
            'package' => ['required', Rule::enum(Package::class)],
            'terms' => ['accepted'],
        ], [], ['terms' => 'voorwaarden']);

        $package = Package::from($data['package']);
        $live = $company->paidLiveCount();

        if ($package->limit() !== null && $live > $package->limit()) {
            return back()->withErrors([
                'package' => "Je hebt nu {$live} betaalde vacatures online. Het pakket {$package->label()} staat er maximaal {$package->limit()} toe. Zet eerst vacatures offline of kies een groter pakket.",
            ]);
        }

        $company->update([
            'package' => $package,
            'package_started_at' => $company->package_started_at ?? now(),
        ]);

        return redirect()->route('employer.dashboard')->with('status', "Pakket {$package->label()} is actief. Je bedrijfspagina staat online. De factuur volgt achteraf.");
    }
}
