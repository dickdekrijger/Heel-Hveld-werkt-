<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        $overdue = Invoice::overdue()->count();

        return [
            Action::make('reminders')->label('Herinneringen')->icon(Heroicon::OutlinedBellAlert)->color('warning')
                ->badge($overdue ?: null)
                ->requiresConfirmation()
                ->modalDescription("Stuur een betalingsherinnering voor {$overdue} vervallen facturen. Facturen die de afgelopen week al een herinnering kregen worden overgeslagen.")
                ->disabled($overdue === 0)
                ->action(function () {
                    $sent = app(InvoiceService::class)->remindOverdue();
                    Notification::make()->success()->title("{$sent} herinneringen verstuurd")->send();
                }),
        ];
    }
}
