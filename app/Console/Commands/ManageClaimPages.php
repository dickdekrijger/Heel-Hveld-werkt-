<?php

namespace App\Console\Commands;

use App\Enums\CompanyOrigin;
use App\Models\Company;
use App\Models\Site;
use App\Services\CompanyCrm;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Klaargezette bedrijfspagina's: dagelijks herinneren en verlopen pagina's offline halen.
 * Met --prepare zet je in één keer de pagina's van alle voorbereide bedrijven van een site klaar.
 */
#[Signature('companies:claim-pages {--prepare= : Site-ID: zet pagina\'s klaar voor alle voorbereide bedrijven zonder pakket} {--days=30 : Looptijd bij --prepare} {--dry-run : Alleen tellen, niets wijzigen of mailen}')]
#[Description('Herinner en verloop klaargezette bedrijfspagina\'s, of zet ze klaar voor een site')]
class ManageClaimPages extends Command
{
    public function handle(CompanyCrm $crm): int
    {
        $dry = (bool) $this->option('dry-run');

        if ($siteId = $this->option('prepare')) {
            return $this->prepare($crm, (int) $siteId, (int) $this->option('days'), $dry);
        }

        $expired = 0;
        Company::query()
            ->whereNull('claimed_at')
            ->whereNotNull('claim_expires_at')
            ->where('claim_expires_at', '<=', now())
            ->chunkById(500, function ($companies) use ($crm, $dry, &$expired) {
                foreach ($companies as $company) {
                    $dry || $crm->expireClaimPage($company);
                    $expired++;
                }
            });

        $reminded = 0;
        Company::claimable()
            ->whereNull('claim_reminded_at')
            ->whereNotNull('email')
            ->where('claim_expires_at', '<=', now()->addDays(Company::CLAIM_REMIND_DAYS)->endOfDay())
            ->with('site')
            ->chunkById(500, function ($companies) use ($crm, $dry, &$reminded) {
                foreach ($companies as $company) {
                    if ($dry ? $company->canBeMailed() : $crm->remindClaimPage($company)) {
                        $reminded++;
                    }
                }
            });

        $this->info(($dry ? '[proef] ' : '')."{$reminded} herinneringen verstuurd, {$expired} pagina's verlopen.");

        return self::SUCCESS;
    }

    private function prepare(CompanyCrm $crm, int $siteId, int $days, bool $dry): int
    {
        $site = Site::find($siteId);
        if (! $site) {
            $this->error("Site {$siteId} bestaat niet.");

            return self::FAILURE;
        }

        $prepared = 0;
        Company::query()
            ->where('site_id', $site->id)
            ->where('origin', CompanyOrigin::Prepared)
            ->where('is_active', true)
            ->whereNull('package')
            ->whereNull('claimed_at')
            ->whereNull('claim_expires_at')
            ->whereNull('mail_refused_at')
            ->whereDoesntHave('users')
            ->chunkById(500, function ($companies) use ($crm, $days, $dry, &$prepared) {
                foreach ($companies as $company) {
                    if ($dry || $crm->prepareClaimPage($company, $days)) {
                        $prepared++;
                    }
                }
            });

        $this->info(($dry ? '[proef] ' : '')."{$prepared} pagina's klaargezet voor {$site->name}.");
        if (! $site->claimable_pages) {
            $this->warn("Let op: klaargezette pagina's staan uit voor {$site->name}. Ze zijn pas zichtbaar als je ze aanzet bij de site in beheer.");
        }

        return self::SUCCESS;
    }
}
