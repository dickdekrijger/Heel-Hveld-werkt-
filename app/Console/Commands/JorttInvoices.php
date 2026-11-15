<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\JorttClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('jortt:invoices {--tradenames : Toon de handelsnamen en hun ID\'s}')]
#[Description('Haal de betaalstatus van openstaande facturen op uit Jortt')]
class JorttInvoices extends Command
{
    public function handle(JorttClient $jortt): int
    {
        if (! $jortt->enabled()) {
            $this->warn('Jortt is niet ingesteld (JORTT_CLIENT_ID / JORTT_CLIENT_SECRET).');

            return self::SUCCESS;
        }

        if ($this->option('tradenames')) {
            $this->table(['ID', 'Handelsnaam'], array_map(fn ($t) => [$t['id'], $t['name']], $jortt->tradenames()));

            return self::SUCCESS;
        }

        $paid = 0;
        Invoice::withoutGlobalScopes()->where('status', InvoiceStatus::Open)->whereNotNull('jortt_id')->each(function (Invoice $invoice) use ($jortt, &$paid) {
            try {
                $paid += $jortt->refresh($invoice) ? 1 : 0;
            } catch (Throwable $e) {
                $this->warn("{$invoice->number}: {$e->getMessage()}");
            }
        });

        $this->info("{$paid} facturen als betaald gemarkeerd.");

        return self::SUCCESS;
    }
}
