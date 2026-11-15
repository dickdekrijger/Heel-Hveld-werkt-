<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Services\InvoiceService;
use App\Services\JorttClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Throwable;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    public function getTitle(): string
    {
        return $this->record->displayNumber().' bewerken';
    }

    protected function getHeaderActions(): array
    {
        return [
            InvoiceResource::sendAction(),
            Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function () {
                    $service = app(InvoiceService::class);
                    $pdf = $service->pdf($this->record);

                    return response()->streamDownload(fn () => print ($pdf), $service->pdfFilename($this->record), ['Content-Type' => 'application/pdf']);
                }),
            Action::make('paid')->label('Markeer betaald')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                ->visible(fn () => $this->record->status === InvoiceStatus::Open)
                ->requiresConfirmation()
                ->action(function () {
                    app(InvoiceService::class)->markPaid($this->record);
                    Notification::make()->success()->title('Gemarkeerd als betaald')->send();
                }),
            Action::make('jortt')->label('Bijwerken uit Jortt')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => $this->record->jortt_id !== null)
                ->action(function () {
                    try {
                        $paid = app(JorttClient::class)->refresh($this->record);
                        Notification::make()->success()->title($paid ? 'Betaald volgens Jortt' : 'Nog niet betaald volgens Jortt')->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Jortt gaf een fout')->body($e->getMessage())->send();
                    }
                }),
            InvoiceResource::creditAction(),
            Action::make('company')->label(fn () => $this->record->company?->name)->icon(Heroicon::OutlinedBuildingOffice2)->color('gray')
                ->url(fn () => CompanyResource::getUrl('edit', ['record' => $this->record->company_id])),
            DeleteAction::make()->visible(fn () => $this->record->status === InvoiceStatus::Concept),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->recalculate();
    }
}
