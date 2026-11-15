<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:remind')]
#[Description('Stuur een betalingsherinnering voor vervallen facturen')]
class RemindInvoices extends Command
{
    public function handle(InvoiceService $invoices): int
    {
        $this->info($invoices->remindOverdue().' herinneringen verstuurd.');

        return self::SUCCESS;
    }
}
