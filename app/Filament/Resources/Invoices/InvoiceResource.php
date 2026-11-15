<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\InvoiceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyEuro;

    protected static string|UnitEnum|null $navigationGroup = 'Administratie';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Facturatie';

    protected static ?string $modelLabel = 'factuur';

    protected static ?string $pluralModelLabel = 'facturen';

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Invoice $record) => $record && $record->status !== InvoiceStatus::Concept;

        return $schema->columns(1)->components([
            Section::make('Factuur')->columns(3)
                ->description(fn (?Invoice $record) => $locked($record) ? 'Deze factuur is definitief. Corrigeren gaat met een creditfactuur.' : null)
                ->schema([
                    Select::make('company_id')->label('Bedrijf')->relationship('company', 'name')->searchable()->required()->disabled(fn ($record) => $record !== null),
                    DatePicker::make('invoice_date')->label('Factuurdatum')->required()->disabled($locked),
                    DatePicker::make('due_date')->label('Vervaldatum')->required()->disabled($locked),
                    DatePicker::make('period_start')->label('Periode van')->disabled($locked),
                    DatePicker::make('period_end')->label('Periode tot en met')->disabled($locked),
                ]),
            Section::make('Regels')->schema([
                Repeater::make('lines')->hiddenLabel()->relationship()->orderColumn('position')->disabled($locked)
                    ->columns(12)->defaultItems(1)->addActionLabel('Regel toevoegen')
                    ->schema([
                        TextInput::make('description')->label('Omschrijving')->required()->columnSpan(6),
                        TextInput::make('quantity')->label('Aantal')->numeric()->default(1)->required()->columnSpan(2),
                        TextInput::make('unit_price')->label('Prijs')->numeric()->prefix('€')->required()->columnSpan(2),
                        TextInput::make('vat_rate')->label('Btw')->numeric()->suffix('%')->default(21)->required()->columnSpan(2),
                    ]),
            ]),
            Section::make('Opmerking')->schema([
                Textarea::make('notes')->hiddenLabel()->rows(3)->helperText('Komt onderaan de factuur.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('company'))
            ->columns([
                TextColumn::make('number')->label('Nummer')->placeholder('Concept')->searchable()->sortable()->weight('medium'),
                TextColumn::make('company.name')->label('Bedrijf')->searchable()->sortable()->wrap(),
                TextColumn::make('invoice_date')->label('Factuurdatum')->date('d-m-Y')->sortable(),
                TextColumn::make('due_date')->label('Vervaldatum')->date('d-m-Y')->sortable()
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('period_start')->label('Periode')->formatStateUsing(fn (Invoice $record) => $record->periodLabel())->placeholder('–'),
                TextColumn::make('total')->label('Totaal')->money('EUR', locale: 'nl')->sortable()->alignEnd(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (Invoice $record) => $record->isOverdue() ? 'Vervallen' : $record->status->label())
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : $record->status->color()),
                IconColumn::make('mailed_at')->label('Gemaild')->boolean(fn ($record) => $record->mailed_at !== null)->tooltip(fn ($record) => $record->mailed_at?->format('d-m-Y H:i')),
                IconColumn::make('jortt_id')->label('Jortt')->boolean(fn ($record) => $record->jortt_id !== null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(collect(InvoiceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                SelectFilter::make('company_id')->label('Bedrijf')->relationship('company', 'name')->searchable(),
                TernaryFilter::make('jortt')->label('In Jortt')
                    ->queries(true: fn ($query) => $query->whereNotNull('jortt_id'), false: fn ($query) => $query->whereNull('jortt_id')),
                Filter::make('overdue')->label('Vervallen')->toggle()->query(fn ($query) => $query->overdue()),
            ])
            ->recordActions([
                static::sendAction(),
                EditAction::make(),
                static::creditAction(),
            ]);
    }

    public static function sendAction(): Action
    {
        return Action::make('send')
            ->label(fn (Invoice $record) => $record->mailed_at ? 'Opnieuw mailen' : 'Versturen')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalDescription(fn (Invoice $record) => ($record->status === InvoiceStatus::Concept ? 'De factuur krijgt een nummer en wordt definitief. ' : '').'Hij wordt gemaild naar '.($record->company?->billingEmail() ?? 'het bedrijf (geen adres bekend!)').'.')
            ->visible(fn (Invoice $record) => $record->status !== InvoiceStatus::Credited)
            ->action(function (Invoice $record) {
                try {
                    $invoice = app(InvoiceService::class)->send($record);
                    Notification::make()->success()->title("Factuur {$invoice->number} verstuurd")->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Versturen mislukt')->body($e->getMessage())->send();
                }
            });
    }

    public static function creditAction(): Action
    {
        return Action::make('credit')->label('Crediteren')->icon(Heroicon::OutlinedReceiptRefund)->color('gray')
            ->requiresConfirmation()
            ->modalDescription('Er komt een creditfactuur als concept met dezelfde regels, negatief. Na versturen staat deze factuur op gecrediteerd.')
            ->visible(fn (Invoice $record) => in_array($record->status, [InvoiceStatus::Open, InvoiceStatus::Paid], true) && ! $record->isCreditNote())
            ->action(function (Invoice $record, $livewire) {
                $credit = app(InvoiceService::class)->credit($record);
                Notification::make()->success()->title('Creditfactuur klaargezet als concept')->send();
                $livewire->redirect(static::getUrl('edit', ['record' => $credit]));
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Invoice::overdue()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
