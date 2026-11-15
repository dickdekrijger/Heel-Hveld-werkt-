<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Facturen';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedDocumentCurrencyEuro;

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_date', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nummer')->placeholder('Concept'),
                TextColumn::make('invoice_date')->label('Factuurdatum')->date('d-m-Y'),
                TextColumn::make('period_start')->label('Periode')->formatStateUsing(fn ($record) => $record->periodLabel()),
                TextColumn::make('total')->label('Totaal')->money('EUR', locale: 'nl'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (InvoiceStatus $state) => $state->label())->color(fn (InvoiceStatus $state) => $state->color()),
            ])
            ->recordActions([
                Action::make('open')->label('Openen')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn ($record) => InvoiceResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
