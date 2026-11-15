<?php

namespace App\Filament\Resources\Applications;

use App\Enums\ApplicationStatus;
use App\Filament\Support\SiteField;
use App\Models\Application;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Bedrijven';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'sollicitatie';

    protected static ?string $pluralModelLabel = 'sollicitaties';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Kandidaat')->columns(2)->schema([
                TextInput::make('name')->label('Naam')->required(),
                TextInput::make('email')->label('E-mailadres')->email()->required(),
                TextInput::make('phone')->label('Telefoonnummer'),
                Placeholder::make('cv')->label('Cv')->content(fn (?Application $record) => $record?->cv_path
                    ? new HtmlString('<a class="text-primary-600 underline" href="'.e(route('admin.applications.cv', $record)).'">Download cv</a>')
                    : 'Geen cv meegestuurd'),
                Textarea::make('motivation')->label('Motivatie')->rows(6)->columnSpanFull(),
            ]),
            Section::make('Afhandeling')->columns(2)->schema([
                Select::make('vacancy_id')->label('Vacature')->relationship('vacancy', 'title')->searchable()->disabled(),
                Select::make('status')->label('Status')->required()
                    ->options(collect(ApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Toggle::make('is_spam')->label('Spam'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['vacancy.company', 'site']))
            ->columns([
                TextColumn::make('name')->label('Kandidaat')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->label('E-mailadres')->searchable()->copyable()->toggleable(),
                TextColumn::make('vacancy.title')->label('Vacature')->wrap()->searchable(),
                TextColumn::make('vacancy.company.name')->label('Bedrijf')->wrap()->toggleable(),
                SiteField::column(),
                IconColumn::make('user_id')->label('Account')->boolean(fn ($record) => $record->user_id !== null)->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (ApplicationStatus $state) => $state->label())->color(fn (ApplicationStatus $state) => $state->color()),
                TextColumn::make('created_at')->label('Ontvangen')->dateTime('d-m-Y H:i')->sortable(),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('status')->label('Status')->options(collect(ApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                SelectFilter::make('vacancy_id')->label('Vacature')->relationship('vacancy', 'title')->searchable(),
                TernaryFilter::make('is_spam')->label('Spam')->default(false),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('spam')->label('Markeer als spam')->icon(Heroicon::OutlinedNoSymbol)
                    ->action(fn (Collection $records) => $records->each->update(['is_spam' => true]))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Application::where('status', ApplicationStatus::New)->where('is_spam', false)->count();

        return $count ? (string) $count : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApplications::route('/'),
            'edit' => Pages\EditApplication::route('/{record}/edit'),
        ];
    }
}
