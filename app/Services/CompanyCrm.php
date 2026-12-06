<?php

namespace App\Services;

use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Enums\Role;
use App\Enums\VacancyStatus;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Site;
use App\Models\User;
use App\Notifications\ClaimPageExpiring;
use App\Notifications\CompanyInvitation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** Acties uit het opvolgbord en de bedrijfspagina in beheer. */
class CompanyCrm
{
    public function __construct(private InvoiceService $invoices) {}

    /**
     * Onboarding: bedrijf wordt klant met een pakket. Zet het bedrijf online
     * (geverifieerd), maakt een account als dat er nog niet is en maakt de jaarfactuur.
     */
    public function makeCustomer(Company $company, Package $package, ?Carbon $start = null, bool $sendInvoice = true, bool $free = false): ?Invoice
    {
        return DB::transaction(function () use ($company, $package, $start, $sendInvoice, $free) {
            $company->forceFill([
                'package' => $package,
                'package_started_at' => $start ?? now(),
                'crm_status' => CrmStatus::Customer,
                'is_verified' => true,
                'is_free' => $free,
            ])->save();

            $this->ensureAccount($company);
            Activity::record('pakket', $company, "Klant geworden met pakket {$package->label()}");

            $invoice = $this->invoices->annual($company, $package, $start);
            if ($invoice && $sendInvoice) {
                $invoice = $this->invoices->send($invoice);
            }

            return $invoice;
        });
    }

    /**
     * Pakket wijzigen. Vacatures gaan opnieuw langs het pakket: past het niet,
     * dan gaan de nieuwste betaalde vacatures terug naar concept.
     * Bij een upgrade binnen de periode volgt een prorata-factuur (concept).
     *
     * @return array{unpublished: int, invoice: ?Invoice}
     */
    public function changePackage(Company $company, Package $package, bool $invoiceUpgrade = true): array
    {
        return DB::transaction(function () use ($company, $package, $invoiceUpgrade) {
            $old = $company->package;
            $company->forceFill([
                'package' => $package,
                'package_started_at' => $company->package_started_at ?? now(),
            ])->save();

            $unpublished = 0;
            if ($limit = $package->limit()) {
                $excess = $company->vacancies()
                    ->where('status', VacancyStatus::Published)
                    ->whereNotIn('employment_type', ['stage', 'vrijwilliger'])
                    ->latest('published_at')
                    ->get()
                    ->slice($limit);

                foreach ($excess as $vacancy) {
                    $vacancy->update(['status' => VacancyStatus::Draft]);
                    $unpublished++;
                }
            }

            $invoice = ($old && $invoiceUpgrade) ? $this->invoices->upgrade($company, $old, $package) : null;
            Activity::record('pakket', $company, 'Pakket '.($old?->label() ?? 'geen').' → '.$package->label(), [
                'oud' => $old?->value, 'nieuw' => $package->value, 'naar_concept' => $unpublished,
            ]);

            return ['unpublished' => $unpublished, 'invoice' => $invoice];
        });
    }

    /** Verhuis een bedrijf met vacatures en sollicitaties naar een andere site. */
    public function moveToSite(Company $company, Site $site): void
    {
        DB::transaction(function () use ($company, $site) {
            $from = $company->site?->name;
            $company->forceFill(['site_id' => $site->id])->save(); // vacatures en sollicitaties volgen via Company::booted()
            Activity::record('bijgewerkt', $company, "Verplaatst van {$from} naar {$site->name}");
        });
    }

    /** Uitnodigingsmail (met link om het account klaar te zetten). */
    public function invite(Company $company, ?string $testRecipient = null): void
    {
        if ($testRecipient) {
            Notification::route('mail', $testRecipient)->notify(new CompanyInvitation($company, test: true));
            Activity::record('gemaild', $company, "Testmail uitnodiging naar {$testRecipient}");

            return;
        }

        if (! $company->canBeMailed()) {
            throw new \RuntimeException($company->mail_refused_at ? 'Dit bedrijf wil geen mail meer ontvangen.' : 'Dit bedrijf heeft geen e-mailadres.');
        }

        Notification::route('mail', $company->email)->notify(new CompanyInvitation($company));

        $company->forceFill([
            'invited_at' => $company->invited_at ?? now(),
            'last_mailed_at' => now(),
            'crm_status' => in_array($company->crm_status, [CrmStatus::New, CrmStatus::ReadyForUpdate], true) ? CrmStatus::Mailed : $company->crm_status,
        ])->save();
        Activity::record('gemaild', $company, "Uitnodiging naar {$company->email}");
    }

    public function refuseMail(Company $company): void
    {
        $company->forceFill(['mail_refused_at' => now(), 'crm_status' => CrmStatus::NotInterested])->save();
        Activity::record('bijgewerkt', $company, 'Wil geen mail meer ontvangen');
    }

    /**
     * Zet een klaargezette pagina (tijdelijk) online. Alleen voor bedrijven zonder pakket
     * en zonder eigen account die geen bezwaar hebben gemaakt. Zichtbaar wordt hij pas
     * als de site klaargezette pagina's toestaat.
     */
    public function prepareClaimPage(Company $company, int $days = Company::CLAIM_DAYS): bool
    {
        if ($company->package !== null || $company->claimed_at !== null || $company->mail_refused_at !== null || ! $company->is_active) {
            return false;
        }

        $company->forceFill([
            'claim_expires_at' => now()->addDays($days)->endOfDay(),
            'claim_reminded_at' => null,
        ])->save();
        Activity::record('klaargezet', $company, "Pagina klaargezet tot {$company->claim_expires_at->format('d-m-Y')}");

        return true;
    }

    /**
     * Het bedrijf neemt zijn klaargezette pagina over: account (bestaand of nieuw) met
     * eigen wachtwoord, en zo nodig meteen klant met het gekozen pakket.
     */
    public function claim(Company $company, string $email, string $password, ?Package $package = null): User
    {
        return DB::transaction(function () use ($company, $email, $password, $package) {
            $user = $company->users()->first();
            if ($user) {
                $user->forceFill(['email' => $email, 'password' => $password])->save();
            } else {
                $user = User::create([
                    'name' => $company->name,
                    'email' => $email,
                    'password' => $password,
                    'role' => Role::Employer,
                    'company_id' => $company->id,
                ]);
            }

            $company->forceFill([
                'email' => $company->email ?: $email,
                'claimed_at' => now(),
                'claim_expires_at' => null,
                'is_verified' => true,
                'crm_status' => $company->crm_status === CrmStatus::Customer ? CrmStatus::Customer : CrmStatus::Agreed,
            ])->save();
            Activity::record('overgenomen', $company, "Pagina overgenomen door {$email}");

            if ($package) {
                $this->makeCustomer($company, $package, sendInvoice: false); // factuur als concept; beheer verstuurt
            }

            return $user;
        });
    }

    /** Het bedrijf wil de klaargezette pagina niet: weg, en niet meer benaderen. */
    public function removeClaimPage(Company $company): void
    {
        $company->forceFill(['claim_expires_at' => null])->save();
        $this->refuseMail($company);
        Activity::record('bijgewerkt', $company, 'Klaargezette pagina weggehaald op verzoek van het bedrijf');
    }

    /** Eén herinnering dat de klaargezette pagina binnenkort verdwijnt. */
    public function remindClaimPage(Company $company): bool
    {
        if (! $company->isClaimable() || ! $company->canBeMailed() || $company->claim_reminded_at !== null) {
            return false;
        }

        Notification::route('mail', $company->email)->notify(new ClaimPageExpiring($company));
        $company->forceFill(['claim_reminded_at' => now(), 'last_mailed_at' => now()])->save();
        Activity::record('gemaild', $company, "Herinnering: pagina verdwijnt op {$company->claim_expires_at->format('d-m-Y')}");

        return true;
    }

    /** De termijn is voorbij en niemand heeft de pagina overgenomen: offline. */
    public function expireClaimPage(Company $company): void
    {
        $company->forceFill(['claim_expires_at' => null])->save();
        Activity::record('bijgewerkt', $company, 'Klaargezette pagina verlopen en offline gehaald');
    }

    public function ensureAccount(Company $company): ?User
    {
        if ($user = $company->users()->first()) {
            return $user;
        }
        if (! $company->email || User::where('email', $company->email)->exists()) {
            return null;
        }

        return User::create([
            'name' => $company->name,
            'email' => $company->email,
            'password' => Str::random(40),
            'role' => Role::Employer,
            'company_id' => $company->id,
        ]);
    }
}
