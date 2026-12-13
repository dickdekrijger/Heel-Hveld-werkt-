<?php

namespace App\Http\Controllers\Auth;

use App\Enums\CompanyOrigin;
use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Services\CompanyCrm;
use App\Support\MetaPixel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EmployerRegistrationController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.employer-register', [
            'selectedPackage' => Package::tryFrom((string) $request->query('pakket')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'city' => ['nullable', 'string', 'max:120'],
            'kvk_number' => ['nullable', 'digits:8'],
            'package' => ['nullable', Rule::enum(Package::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['company_name' => 'bedrijfsnaam', 'kvk_number' => 'KvK-nummer']);

        $user = DB::transaction(function () use ($data) {
            $company = Company::create([
                'name' => $data['company_name'],
                'email' => $data['email'],
                'city' => ($data['city'] ?? null) ?: Site::current()->municipality,
                'site_id' => Site::current()->id,
                'origin' => CompanyOrigin::SelfRegistered,
                'crm_status' => filled($data['package'] ?? null) ? CrmStatus::Customer : CrmStatus::New,
                'is_verified' => true,
                'kvk_number' => $data['kvk_number'] ?? null,
                'package' => $data['package'] ?? null,
                'package_started_at' => filled($data['package'] ?? null) ? now() : null,
            ]);

            return User::create([
                'name' => $data['company_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::Employer,
                'company_id' => $company->id,
            ]);
        });

        // Pakket gekozen: direct klant, jaarfactuur klaar als concept voor beheer.
        if ($package = Package::tryFrom((string) ($data['package'] ?? ''))) {
            app(CompanyCrm::class)->makeCustomer($user->company, $package, sendInvoice: false);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Het belangrijkste meetpunt van de werkgeverscampagnes.
        app(MetaPixel::class)->track('CompleteRegistration', [
            'content_name' => 'werkgever',
            'content_category' => filled($data['package'] ?? null) ? 'met pakket' : 'zonder pakket',
        ], $data['email']);

        return redirect()->route('employer.dashboard')
            ->with('status', 'Je bedrijfsaccount is aangemaakt. Vul je bedrijfspagina aan en zet je eerste vacature klaar.');
    }
}
