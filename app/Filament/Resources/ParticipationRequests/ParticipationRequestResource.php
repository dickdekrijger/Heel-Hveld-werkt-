<?php

namespace App\Filament\Resources\ParticipationRequests;

use App\Enums\ParticipationStatus;
use App\Enums\ParticipationType;
use App\Filament\Support\SiteField;
use App\Models\ParticipationRequest;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ParticipationRequestResource extends Resource
{
    protected static ?string $model = ParticipationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static string|UnitEnum|null $navigationGroup = 'Meedoen';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Aanvragen';

    protected static ?string $modelLabel = 'aanvraag';

    protected static ?string $pluralModelLabel = 'aanvragen';

    protected static ?string $recordTitleAttribute = 'name';

    public static function typeOptions(): array
    {
        return collect(ParticipationType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Aanvrager')->columns(2)->schema([
                TextInput::make('name')->label('Naam')->required(),
                Select::make('type')->label('Soort plek')->required()->options(static::typeOptions()),
                TextInput::make('phone')->label('Telefoonnummer')->tel(),
                TextInput::make('email')->label('E-mailadres')->email(),
                TextInput::make('hours_per_week')->label('Uren per week'),
                Select::make('user_id')->label('Account')->relationship('user', 'email')->searchable(),
                Textarea::make('interests')->label('Goed in of lijkt leuk')->rows(4)->columnSpanFull(),
            ]),
            Section::make('Afhandeling')->columns(2)->schema([
                SiteField::select(),
                Select::make('status')->label('Status')->required()->default('new')
                    ->options(collect(ParticipationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Textarea::make('notes')->label('Aantekeningen')->rows(4)->columnSpanFull()->helperText('Alleen zichtbaar in beheer.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->weight('medium'),
                TextColumn::make('type')->label('Soort plek')->badge()->color('gray')->formatStateUsing(fn (ParticipationType $state) => $state->label()),
                TextColumn::make('phone')->label('Telefoon')->copyable(),
                TextColumn::make('email')->label('E-mailadres')->copyable()->toggleable(),
                IconColumn::make('user_id')->label('Account')->boolean(fn ($record) => $record->user_id !== null)->toggleable(),
                SiteField::column(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (ParticipationStatus $state) => $state->label())->color(fn (ParticipationStatus $state) => $state->color()),
                TextColumn::make('created_at')->label('Ontvangen')->dateTime('d-m-Y H:i')->sortable(),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('type')->label('Soort plek')->options(static::typeOptions()),
                SelectFilter::make('status')->label('Status')->options(collect(ParticipationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->recordActions([EditAction::make()->url(fn ($record) => static::getUrl('edit', ['record' => $record]))])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ParticipationRequest::where('status', ParticipationStatus::New)->count();

        return $count ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListParticipationRequests::route('/'),
            'create' => Pages\CreateParticipationRequest::route('/create'),
            'edit' => Pages\EditParticipationRequest::route('/{record}/edit'),
        ];
    }
}
