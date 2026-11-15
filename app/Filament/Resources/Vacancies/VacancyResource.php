<?php

namespace App\Filament\Resources\Vacancies;

use App\Enums\EmploymentType;
use App\Enums\SalaryPeriod;
use App\Enums\VacancyStatus;
use App\Filament\Support\SiteField;
use App\Models\Vacancy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class VacancyResource extends Resource
{
    protected static ?string $model = Vacancy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Bedrijven';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'vacature';

    protected static ?string $pluralModelLabel = 'vacatures';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        $options = fn ($enum) => collect($enum::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();

        return $schema->columns(1)->components([
            Section::make('Vacature')->columns(2)->schema([
                Select::make('company_id')->label('Bedrijf')->required()->searchable()
                    ->relationship('company', 'name', fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]))
                    ->default(fn () => request()->integer('company') ?: null)
                    ->helperText('De vacature komt op de site van het bedrijf.'),
                Select::make('sector_id')->label('Sector')->relationship('sector', 'name')->preload(),
                TextInput::make('title')->label('Functietitel')->required()->maxLength(160)->columnSpanFull(),
                MarkdownEditor::make('description')->label('Omschrijving')->required()->columnSpanFull()
                    ->toolbarButtons(['heading', 'bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
            ]),
            Section::make('Voorwaarden')->columns(2)->schema([
                Select::make('employment_type')->label('Dienstverband')->required()->options($options(EmploymentType::class))->default('fulltime'),
                Toggle::make('remote_possible')->label('Thuiswerken mogelijk')->inline(false),
                TextInput::make('hours_min')->label('Uren van')->numeric()->minValue(1)->maxValue(60),
                TextInput::make('hours_max')->label('Uren tot')->numeric()->minValue(1)->maxValue(60)->gte('hours_min'),
                Select::make('salary_period')->label('Salarisperiode')->options($options(SalaryPeriod::class))->default('maand')->required(),
                TextInput::make('location')->label('Werklocatie')->required()->default('Hardinxveld-Giessendam'),
                TextInput::make('salary_min')->label('Salaris van (€)')->numeric()->minValue(0),
                TextInput::make('salary_max')->label('Salaris tot (€)')->numeric()->minValue(0)->gte('salary_min'),
                TextInput::make('video_url')->label('Video')->url()->prefixIcon(Heroicon::OutlinedVideoCamera)
                    ->helperText('Link naar YouTube of Vimeo.')->columnSpanFull(),
            ]),
            Section::make('Publicatie')->columns(3)->schema([
                Select::make('status')->label('Status')->required()->options($options(VacancyStatus::class))->default('published'),
                DateTimePicker::make('published_at')->label('Gepubliceerd op')->seconds(false)->helperText('Leeg = direct bij publiceren.'),
                DatePicker::make('closes_at')->label('Verloopt op'),
                TextInput::make('apply_email')->label('Sollicitaties naar')->email(),
                TextInput::make('apply_phone')->label('Telefoon voor vragen'),
                TextInput::make('apply_url')->label('Externe sollicitatielink')->url(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['company', 'site', 'sector'])->withCount('applications'))
            ->columns([
                TextColumn::make('title')->label('Functietitel')->searchable()->sortable()->weight('medium')->wrap(),
                TextColumn::make('company.name')->label('Bedrijf')->searchable()->sortable()->wrap(),
                SiteField::column(),
                TextColumn::make('sector.name')->label('Sector')->toggleable(),
                TextColumn::make('location')->label('Plaats')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employment_type')->label('Dienstverband')->formatStateUsing(fn (EmploymentType $state) => $state->label())->sortable(),
                IconColumn::make('remote_possible')->label('Thuis')->boolean()->toggleable(),
                TextColumn::make('applications_count')->label('Reacties')->alignCenter()->sortable(),
                TextColumn::make('published_at')->label('Gepubliceerd')->date('d-m-Y')->sortable()->placeholder('–'),
                TextColumn::make('closes_at')->label('Verloopt')->date('d-m-Y')->sortable()->placeholder('–')
                    ->color(fn ($record) => $record->closes_at?->isPast() ? 'danger' : null),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (VacancyStatus $state) => $state->label())->color(fn (VacancyStatus $state) => $state->color()),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('employment_type')->label('Dienstverband')->options(collect(EmploymentType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                SelectFilter::make('sector_id')->label('Sector')->relationship('sector', 'name'),
                SelectFilter::make('status')->label('Status')->options(collect(VacancyStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('view')->label('Bekijken')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Vacancy $record) => $record->site?->url('/vacatures/'.$record->slug), shouldOpenInNewTab: true),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()])]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVacancies::route('/'),
            'create' => Pages\CreateVacancy::route('/create'),
            'edit' => Pages\EditVacancy::route('/{record}/edit'),
        ];
    }
}
