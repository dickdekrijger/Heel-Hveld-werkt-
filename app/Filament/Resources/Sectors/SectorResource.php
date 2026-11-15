<?php

namespace App\Filament\Resources\Sectors;

use App\Models\Sector;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class SectorResource extends Resource
{
    protected static ?string $model = Sector::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'sector';

    protected static ?string $pluralModelLabel = 'sectoren';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Naam')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Sector $record) => $record ? null : $set('slug', Str::slug(str_replace('&', '', (string) $state)))),
                TextInput::make('slug')->label('URL')->required()->unique(ignoreRecord: true)->rule('alpha_dash')
                    ->helperText('Gebruikt in /vacatures?sector=…'),
                TextInput::make('position')->label('Volgorde')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->modifyQueryUsing(fn ($query) => $query->withCount(['vacancies' => fn ($query) => $query->live()]))
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->weight('medium'),
                TextColumn::make('slug')->label('URL'),
                TextColumn::make('vacancies_count')->label('Vacatures')->alignCenter()->sortable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSectors::route('/'),
            'create' => Pages\CreateSector::route('/create'),
            'edit' => Pages\EditSector::route('/{record}/edit'),
        ];
    }
}
