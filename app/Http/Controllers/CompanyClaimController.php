<?php

namespace App\Http\Controllers;

use App\Enums\Package;
use App\Models\Company;
use App\Notifications\ClaimLink;
use App\Services\CompanyCrm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Klaargezette bedrijfspagina's overnemen of laten weghalen. De links zijn ondertekend
 * en gaan alleen naar het e-mailadres dat we van het bedrijf hebben.
 */
class CompanyClaimController extends Controller
{
    /** Vanaf de publieke pagina: stuur de links naar het bekende e-mailadres van het bedrijf. */
    public function requestLink(Company $company): RedirectResponse
    {
        abort_unless($company->isClaimable(), 404);

        if (! $company->canBeMailed()) {
            return back()->with('status', "We hebben geen e-mailadres van {$company->name}. Mail ons via {$company->site->contactEmail()}, dan helpen we je verder.");
        }

        Notification::route('mail', $company->email)->notify(new ClaimLink($company));

        return back()->with('status', 'We hebben een link gestuurd naar '.self::maskEmail($company->email).'. Daarmee neem je de pagina over of haal je hem weg.');
    }

    public function edit(Company $company): View|RedirectResponse
    {
        if ($redirect = $this->alreadyClaimed($company)) {
            return $redirect;
        }

        return view('companies.claim', ['company' => $company, 'email' => $company->users()->value('email') ?? $company->email]);
    }

    public function update(Request $request, Company $company, CompanyCrm $crm): RedirectResponse
    {
        if ($redirect = $this->alreadyClaimed($company)) {
            return $redirect;
        }

        $existingUserId = $company->users()->value('id');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($existingUserId)],
            'password' => ['required', 'confirmed', Password::min(8)],
            'package' => ['nullable', Rule::enum(Package::class)],
            'terms' => ['exclude_without:package', 'accepted'],
        ], [], ['terms' => 'voorwaarden']);

        $package = Package::tryFrom((string) ($data['package'] ?? ''));
        $user = $crm->claim($company, $data['email'], $data['password'], $package);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('employer.dashboard')->with('status', $package
            ? "Welkom! De pagina van {$company->name} is van jou en pakket {$package->label()} is actief. De factuur volgt achteraf."
            : "Welkom! De pagina van {$company->name} is van jou. Vul hem aan en zet je eerste vacature klaar. Kies een pakket zodra je betaalde vacatures online wilt zetten.");
    }

    public function confirmRemove(Company $company): View
    {
        return view('companies.remove', ['company' => $company, 'done' => $company->mail_refused_at !== null]);
    }

    public function remove(Company $company, CompanyCrm $crm): View
    {
        if ($company->package === null && $company->mail_refused_at === null) {
            $crm->removeClaimPage($company);
        }

        return view('pages.message', [
            'title' => 'Pagina weggehaald',
            'heading' => 'De pagina is weggehaald',
            'body' => "De pagina van {$company->name} staat niet meer online en we benaderen je niet meer. Toch interesse? Je bent altijd welkom om je aan te melden.",
        ]);
    }

    private function alreadyClaimed(Company $company): ?RedirectResponse
    {
        if ($company->claimed_at === null && $company->package === null) {
            return null;
        }

        return redirect()->route('employer.login')
            ->with('status', "{$company->name} heeft al een account. Log in, of gebruik \"Wachtwoord vergeten\" als je het wachtwoord niet weet.");
    }

    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return Str::substr($local, 0, 1).str_repeat('•', max(2, Str::length($local) - 1)).'@'.$domain;
    }
}
