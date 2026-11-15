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
