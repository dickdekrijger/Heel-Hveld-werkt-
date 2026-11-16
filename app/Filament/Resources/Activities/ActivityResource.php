<?php

namespace App\Filament\Resources\Activities;

use App\Models\Activity;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Logboek';

    protected static ?string $modelLabel = 'handeling';

    protected static ?string $pluralModelLabel = 'handelingen';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Handeling')->columns(3)->schema([
                TextEntry::make('created_at')->label('Wanneer')->dateTime('d-m-Y H:i:s'),
                TextEntry::make('event')->label('Handeling')->formatStateUsing(fn ($record) => $record->eventLabel()),
                TextEntry::make('causer.name')->label('Wie')->default(fn (Activity $record) => $record->properties['wie'] ?? 'Systeem'),
                TextEntry::make('subject_type')->label('Soort')->formatStateUsing(fn ($record) => $record->subjectTypeLabel()),
                TextEntry::make('description')->label('Waarover')->columnSpan(2),
            ]),
            Section::make('Details')->schema([
                KeyValueEntry::make('changes')->label('Gegeven / Waarde')
                    ->keyLabel('Gegeven')->valueLabel('Waarde')
                    ->state(fn (Activity $record) => static::flatten($record->properties ?? []))
                    ->placeholder('Geen details'),
            ]),
            Section::make('Vanaf welk apparaat')->columns(3)->schema([
                TextEntry::make('device')->label('Apparaat')->state(fn (Activity $record) => $record->device()),
                TextEntry::make('ip_address')->label('IP-adres')->placeholder('–'),
                TextEntry::make('user_agent')->label('Browser')->placeholder('–')->columnSpanFull(),
            ]),
        ]);
    }

    /** @return array<string, string> */
    public static function flatten(array $properties): array
    {
        $old = $properties['oud'] ?? [];
        $new = $properties['nieuw'] ?? null;
        if ($new === null) {
            return collect($properties)->map(fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v))->all();
        }

        return collect($new)->mapWithKeys(fn ($v, $k) => [
            $k => (is_scalar($old[$k] ?? null) ? ($old[$k] ?? '–') : '–').' → '.(is_scalar($v) ? $v : json_encode($v)),
        ])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('causer'))
            ->columns([
                TextColumn::make('created_at')->label('Wanneer')->dateTime('d-m-Y H:i')->sortable(),
                TextColumn::make('event')->label('Handeling')->badge()->color('gray')->formatStateUsing(fn ($record) => $record->eventLabel()),
                TextColumn::make('causer.name')->label('Wie')->default(fn (Activity $record) => $record->properties['wie'] ?? 'Systeem')->searchable(),
                TextColumn::make('subject_type')->label('Soort')->formatStateUsing(fn ($record) => $record->subjectTypeLabel()),
                TextColumn::make('description')->label('Waarover')->searchable()->wrap()->limit(80),
                TextColumn::make('properties')->label('Details')->state(fn (Activity $record) => collect(array_keys($record->properties['nieuw'] ?? []))->implode(', ') ?: null)->placeholder('–')->limit(50),
            ])
            ->filters([
                SelectFilter::make('event')->label('Handeling')->options(Activity::EVENTS),
                SelectFilter::make('causer_id')->label('Wie')->options(fn () => User::whereIn('id', Activity::query()->distinct()->pluck('causer_id')->filter())->pluck('name', 'id')),
                Filter::make('period')->schema([DatePicker::make('from')->label('Van'), DatePicker::make('until')->label('Tot en met')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($query, $d) => $query->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()->url(fn ($record) => static::getUrl('view', ['record' => $record]))]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivities::route('/'),
            'view' => Pages\ViewActivity::route('/{record}'),
        ];
    }
}
