<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Resources\Companies\RelationManagers\ActivitiesRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Werkzoekenden en beheerders (werkgevers-accounts zitten bij het bedrijf). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Bedrijven';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Werkzoekenden';

    protected static ?string $modelLabel = 'werkzoekende';

    protected static ?string $pluralModelLabel = 'werkzoekenden';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Naam')->required(),
                TextInput::make('email')->label('E-mailadres')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('phone')->label('Telefoonnummer'),
                TextInput::make('city')->label('Woonplaats'),
                TextInput::make('headline')->label('Functietitel')->helperText('Wat voor werk zoekt deze persoon?'),
                DatePicker::make('created_at')->label('Aangemeld op')->disabled()->dehydrated(false)->visibleOn('edit'),
                TextInput::make('password')->label('Wachtwoord')->password()->revealable()->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Laat leeg om het huidige wachtwoord te behouden.' : null),
                Toggle::make('is_admin')->label('Beheerder')->inline(false)
                    ->helperText('Mag inloggen op dit beheer.')
                    ->afterStateHydrated(fn (Toggle $component, ?User $record) => $component->state($record?->isAdmin() ?? false))
                    ->dehydrated(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('applications'))
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->label('E-mailadres')->searchable()->copyable(),
                TextColumn::make('city')->label('Woonplaats')->searchable()->toggleable(),
                TextColumn::make('created_at')->label('Aangemeld op')->date('d-m-Y')->sortable(),
                IconColumn::make('cv_path')->label('Cv')->boolean(fn ($record) => (bool) $record->cv_path),
                TextColumn::make('applications_count')->label('Sollicitaties')->alignCenter()->sortable(),
                IconColumn::make('role')->label('Beheerder')->boolean(fn ($record) => $record->isAdmin()),
                IconColumn::make('cv_searchable')->label('In cv-database')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('created_at')->label('Aangemeld op')
                    ->schema([DatePicker::make('from')->label('Aangemeld vanaf'), DatePicker::make('until')->label('Aangemeld tot en met')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '<=', $d))),
                TernaryFilter::make('admin')->label('Beheerder')
                    ->queries(true: fn ($query) => $query->where('role', Role::Admin), false: fn ($query) => $query->where('role', Role::Candidate)),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', '!=', Role::Employer);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ParticipationRequestsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
