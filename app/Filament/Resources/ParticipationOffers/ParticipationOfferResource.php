<?php

namespace App\Filament\Resources\ParticipationOffers;

use App\Enums\OfferStatus;
use App\Enums\ParticipationType;
use App\Filament\Resources\ParticipationRequests\ParticipationRequestResource;
use App\Filament\Support\SiteField;
use App\Models\ParticipationOffer;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ParticipationOfferResource extends Resource
{
    protected static ?string $model = ParticipationOffer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Meedoen';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Aangeboden plekken';

    protected static ?string $modelLabel = 'aangeboden plek';

    protected static ?string $pluralModelLabel = 'aangeboden plekken';

    protected static ?string $recordTitleAttribute = 'organisation';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Afzender')->columns(2)->schema([
                TextInput::make('name')->label('Naam')->required(),
                TextInput::make('organisation')->label('Organisatie'),
                TextInput::make('email')->label('E-mailadres')->email()->required(),
                Textarea::make('message')->label('Bericht')->required()->rows(5)->columnSpanFull(),
            ]),
            Section::make('Afhandeling')->columns(2)->schema([
                SiteField::select(),
                Select::make('company_id')->label('Bedrijf')->relationship('company', 'name')->searchable()
                    ->helperText('Koppel aan een bedrijf als de organisatie al op het platform staat.'),
                Select::make('type')->label('Soort plek')->options(ParticipationRequestResource::typeOptions()),
                Select::make('status')->label('Status')->required()->default('new')
                    ->options(collect(OfferStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Textarea::make('notes')->label('Aantekeningen')->rows(4)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('organisation')->label('Organisatie')->searchable()->placeholder('–')->weight('medium'),
                TextColumn::make('name')->label('Contactpersoon')->searchable(),
                TextColumn::make('email')->label('E-mailadres')->copyable()->toggleable(),
                TextColumn::make('message')->label('Bericht')->limit(60)->tooltip(fn ($record) => $record->message)->wrap(),
                TextColumn::make('company.name')->label('Bedrijf')->placeholder('–')->toggleable(),
                TextColumn::make('type')->label('Soort plek')->formatStateUsing(fn (?ParticipationType $state) => $state?->label())->placeholder('–'),
                SiteField::column(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (OfferStatus $state) => $state->label())->color(fn (OfferStatus $state) => $state->color()),
                TextColumn::make('created_at')->label('Ontvangen')->dateTime('d-m-Y H:i')->sortable(),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('type')->label('Soort plek')->options(ParticipationRequestResource::typeOptions()),
                SelectFilter::make('status')->label('Status')->options(collect(OfferStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                SelectFilter::make('company_id')->label('Bedrijf')->relationship('company', 'name')->searchable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ParticipationOffer::where('status', OfferStatus::New)->count();

        return $count ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListParticipationOffers::route('/'),
            'create' => Pages\CreateParticipationOffer::route('/create'),
            'edit' => Pages\EditParticipationOffer::route('/{record}/edit'),
        ];
    }
}
