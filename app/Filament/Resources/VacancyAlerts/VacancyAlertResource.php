<?php

namespace App\Filament\Resources\VacancyAlerts;

use App\Enums\AlertFrequency;
use App\Filament\Support\SiteField;
use App\Mail\VacancyAlertMail;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

class VacancyAlertResource extends Resource
{
    protected static ?string $model = VacancyAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Bedrijven';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'vacature-alert';

    protected static ?string $pluralModelLabel = 'vacature-alerts';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['site', 'sector']))
            ->columns([
                TextColumn::make('email')->label('E-mailadres')->searchable()->copyable(),
                SiteField::column(),
                TextColumn::make('sector.name')->label('Vakgebied')->placeholder('Alle vakgebieden'),
                TextColumn::make('frequency')->label('Hoe vaak')->formatStateUsing(fn (AlertFrequency $state) => $state->label()),
                IconColumn::make('confirmed_at')->label('Bevestigd')->boolean(fn ($record) => $record->confirmed_at !== null),
                TextColumn::make('last_sent_at')->label('Laatst gemaild')->dateTime('d-m-Y H:i')->placeholder('Nog niet')->sortable(),
                TextColumn::make('created_at')->label('Aangemaakt')->date('d-m-Y')->sortable(),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('frequency')->label('Hoe vaak')->options(collect(AlertFrequency::cases())->mapWithKeys(fn ($f) => [$f->value => $f->label()])),
                SelectFilter::make('sector_id')->label('Vakgebied')->relationship('sector', 'name'),
                TernaryFilter::make('confirmed')->label('Bevestigd')
                    ->queries(true: fn ($query) => $query->whereNotNull('confirmed_at'), false: fn ($query) => $query->whereNull('confirmed_at')),
            ])
            ->recordActions([
                Action::make('preview')->label('Voorbeeldmail')->icon(Heroicon::OutlinedEnvelope)
                    ->modalDescription(fn () => 'Stuurt de alert met de nieuwste vacatures naar jouw adres ('.auth()->user()->email.').')
                    ->requiresConfirmation()
                    ->action(function (VacancyAlert $record) {
                        $vacancies = Vacancy::live()->where('site_id', $record->site_id)
                            ->when($record->sector_id, fn ($query) => $query->where('sector_id', $record->sector_id))
                            ->with('company')->latest('published_at')->take(5)->get();
                        if ($vacancies->isEmpty()) {
                            Notification::make()->warning()->title('Er zijn geen vacatures voor deze alert.')->send();

                            return;
                        }
                        Mail::to(auth()->user()->email)->send(new VacancyAlertMail($record, $vacancies));
                        Notification::make()->success()->title('Voorbeeldmail verstuurd')->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListVacancyAlerts::route('/')];
    }
}
