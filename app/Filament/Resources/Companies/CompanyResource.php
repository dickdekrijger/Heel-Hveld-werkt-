<?php

namespace App\Filament\Resources\Companies;

use App\Enums\CompanyOrigin;
use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Filament\Support\SiteField;
use App\Models\Company;
use App\Services\CompanyCrm;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Bedrijven';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'bedrijf';

    protected static ?string $pluralModelLabel = 'bedrijven';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'city', 'kvk_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Bedrijf')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Bedrijf')->icon(Heroicon::OutlinedBuildingOffice)->schema([
                    Section::make('Bedrijf')->columns(2)->schema([
                        TextInput::make('name')->label('Bedrijfsnaam')->required()->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, ?Company $record) => $record ? null : $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')->label('URL')->required()->maxLength(190)
                            ->prefix('/bedrijven/')
                            ->unique(ignoreRecord: true)
                            ->rule('alpha_dash'),
                        TextInput::make('website')->label('Website')->url()->maxLength(190),
                        TextInput::make('city')->label('Plaats')->required()->maxLength(120),
                        TextInput::make('phone')->label('Telefoonnummer')->tel()->maxLength(30),
                        TextInput::make('kvk_number')->label('KvK-nummer')->maxLength(20),
                        TextInput::make('address')->label('Adres')->maxLength(190),
                        TextInput::make('postcode')->label('Postcode')->maxLength(10)
                            ->helperText('Wordt bij opslaan op de kaart gezet (werk op fietsafstand).'),
                        SiteField::select(),
                        Select::make('sector_id')->label('Sector')->relationship('sector', 'name')->preload(),
                        FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('logos')
                            ->imageEditor()->maxSize(2048)->columnSpanFull(),
                        Textarea::make('about')->label('Over het bedrijf')->rows(6)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Account, facturatie & opvolging')->icon(Heroicon::OutlinedUserCircle)->schema([
                    Section::make('Account')->columns(2)->schema([
                        TextInput::make('email')->label('E-mailadres')->email()->required()->maxLength(190)
                            ->helperText('Het bedrijf logt hiermee in op het werkgeversportaal.'),
                        TextInput::make('account_password')->label('Wachtwoord')->password()->revealable()
                            ->minLength(8)->dehydrated(false)
                            ->helperText('Laat leeg om het huidige wachtwoord te behouden.'),
                        Select::make('package')->label('Vacaturepakket')
                            ->options(collect(Package::cases())->mapWithKeys(fn (Package $p) => [$p->value => $p->label().($p->monthlyPrice() ? ' · € '.$p->monthlyPrice().' per maand' : ' · op aanvraag')]))
                            ->placeholder('Geen pakket')
                            ->disabled(fn (?Company $record) => $record !== null)
                            ->dehydrated(fn (?Company $record) => $record === null)
                            ->helperText(fn (?Company $record) => $record ? 'Wijzigen gaat met "Pakket wijzigen" bovenaan; dan gaan de vacatures opnieuw langs het pakket.' : null),
                        Select::make('crm_status')->label('Status')->required()
                            ->options(CrmStatus::options())->default(CrmStatus::New->value)
                            ->helperText('Waar we staan met dit bedrijf. Klant maken gaat via het opvolgbord, met de onboarding erbij.'),
                        Select::make('origin')->label('Herkomst')
                            ->options(collect(CompanyOrigin::cases())->mapWithKeys(fn ($o) => [$o->value => $o->label()]))
                            ->default(CompanyOrigin::Prepared->value)->required(),
                        Toggle::make('is_verified')->label('Geverifieerd bedrijf')
                            ->helperText('Alleen geverifieerde bedrijven met een pakket staan online.'),
                        Toggle::make('is_free')->label('Gratis')
                            ->helperText('Hoeft niet te betalen. Staat dan niet bij de klanten die nog gefactureerd moeten worden.'),
                        Toggle::make('is_active')->label('Actief')->default(true),
                    ]),
                    Section::make('Facturatie')->columns(2)->schema([
                        TextInput::make('billing_street')->label('Straat en huisnummer')->maxLength(190),
                        TextInput::make('billing_postcode')->label('Postcode')->maxLength(10),
                        TextInput::make('billing_city')->label('Plaats')->maxLength(120),
                        TextInput::make('invoice_email')->label('E-mailadres voor facturen')->email()
                            ->helperText('Als facturen naar een ander adres moeten dan het inlogadres, bijvoorbeeld de boekhouding. Leeg = het gewone e-mailadres.'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('site')->withCount([
                'vacancies as live_count' => fn ($query) => $query->live(),
                'users',
            ]))
            ->columns([
                ImageColumn::make('logo_path')->label('')->disk('public')->size(36)->extraImgAttributes(['class' => 'object-contain']),
                TextColumn::make('name')->label('Bedrijfsnaam')->searchable()->sortable()->weight('medium')->wrap(),
                TextColumn::make('email')->label('E-mailadres')->searchable()->copyable()->toggleable(),
                TextColumn::make('city')->label('Plaats')->searchable()->sortable()->toggleable(),
                SiteField::column(),
                TextColumn::make('live_count')->label('Vacatures')->numeric()->sortable()->alignCenter(),
                TextColumn::make('package')->label('Pakket')->badge()->formatStateUsing(fn (?Package $state) => $state?->label())->placeholder('–')->sortable(),
                TextColumn::make('origin')->label('Herkomst')->formatStateUsing(fn (CompanyOrigin $state) => $state->shortLabel())->toggleable(),
                IconColumn::make('invited_at')->label('Uitgenodigd')->boolean(fn ($record) => $record->invited_at !== null)->tooltip(fn ($record) => $record->invited_at?->format('d-m-Y H:i'))->toggleable(),
                IconColumn::make('mail_refused_at')->label('Mail geweigerd')->boolean(fn ($record) => $record->mail_refused_at !== null)->trueColor('danger')->falseIcon(null)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('crm_status')->label('Opvolging')->badge()->formatStateUsing(fn (CrmStatus $state) => $state->label())->color(fn (CrmStatus $state) => $state->color())->sortable(),
                TextColumn::make('claim_expires_at')->label('Klaargezet tot')->date('d-m-Y')->placeholder('–')->sortable()->toggleable(),
                IconColumn::make('is_verified')->label('Geverifieerd')->boolean()->sortable(),
                IconColumn::make('users_count')->label('Aangemeld')->boolean(fn ($record) => $record->users_count > 0)->tooltip('Heeft een account op het werkgeversportaal'),
            ])
            ->filters([
                SiteField::filter(),
                SelectFilter::make('package')->label('Pakket')->options(collect(Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])),
                SelectFilter::make('crm_status')->label('Opvolging')->options(CrmStatus::options())->multiple(),
                TernaryFilter::make('has_vacancies')->label('Heeft vacatures')
                    ->queries(true: fn ($query) => $query->whereHas('vacancies', fn ($query) => $query->live()), false: fn ($query) => $query->whereDoesntHave('vacancies', fn ($query) => $query->live())),
                TernaryFilter::make('is_verified')->label('Geverifieerd'),
                TernaryFilter::make('is_free')->label('Gratis'),
                SelectFilter::make('origin')->label('Herkomst')->options(collect(CompanyOrigin::cases())->mapWithKeys(fn ($o) => [$o->value => $o->label()])),
                Filter::make('not_invited')->label('Nog niet uitgenodigd')->toggle()->query(fn ($query) => $query->whereNull('invited_at')->whereNull('mail_refused_at')),
                Filter::make('claim_page')->label('Pagina klaargezet')->toggle()->query(fn ($query) => $query->whereNotNull('claim_expires_at')),
                Filter::make('mail_refused')->label('Mail geweigerd')->toggle()->query(fn ($query) => $query->whereNotNull('mail_refused_at')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('preview')->label('Voorbeeld')->icon(Heroicon::OutlinedEye)
                        ->url(fn (Company $record) => $record->site?->url('/bedrijven/'.$record->slug), shouldOpenInNewTab: true),
                    static::testMailAction(),
                    static::inviteAction(),
                    static::prepareClaimAction(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('invite')->label('Uitnodiging mailen')->icon(Heroicon::OutlinedEnvelope)
                        ->requiresConfirmation()
                        ->modalDescription('Bedrijven zonder e-mailadres of die mail weigeren worden overgeslagen.')
                        ->action(function (Collection $records) {
                            $sent = 0;
                            foreach ($records as $company) {
                                if ($company->canBeMailed()) {
                                    app(CompanyCrm::class)->invite($company);
                                    $sent++;
                                }
                            }
                            Notification::make()->title("{$sent} uitnodigingen verstuurd")->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('prepareClaim')->label('Pagina klaarzetten ('.Company::CLAIM_DAYS.' dagen)')->icon(Heroicon::OutlinedClock)
                        ->requiresConfirmation()
                        ->modalDescription('De pagina staat tijdelijk online met de melding dat het bedrijf nog niet meedoet, alleen als de site klaargezette pagina\'s toont. Bedrijven met een pakket, een account of een afmelding worden overgeslagen.')
                        ->action(function (Collection $records) {
                            $done = $records->filter(fn (Company $company) => ! $company->hasAccount() && app(CompanyCrm::class)->prepareClaimPage($company))->count();
                            Notification::make()->title("{$done} pagina's klaargezet")->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function testMailAction(): Action
    {
        return Action::make('testmail')->label('Testmail')->icon(Heroicon::OutlinedBeaker)
            ->action(function (Company $record) {
                app(CompanyCrm::class)->invite($record, testRecipient: auth()->user()->email);
                Notification::make()->title('Testmail verstuurd naar '.auth()->user()->email)->success()->send();
            });
    }

    public static function inviteAction(): Action
    {
        return Action::make('invite')->label('Mail sturen')->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->modalHeading(fn (Company $record) => "Uitnodiging mailen naar {$record->name}")
            ->modalDescription(fn (Company $record) => $record->invited_at ? 'Dit bedrijf is al eerder uitgenodigd op '.$record->invited_at->format('d-m-Y').'.' : 'Het bedrijf krijgt een uitnodiging om mee te doen.')
            ->disabled(fn (Company $record) => ! $record->canBeMailed())
            ->action(function (Company $record) {
                app(CompanyCrm::class)->invite($record);
                Notification::make()->title('Uitnodiging verstuurd')->success()->send();
            });
    }

    public static function prepareClaimAction(): Action
    {
        return Action::make('prepareClaim')->label('Pagina klaarzetten')->icon(Heroicon::OutlinedClock)
            ->requiresConfirmation()
            ->modalHeading(fn (Company $record) => "Pagina van {$record->name} klaarzetten")
            ->modalDescription(fn (Company $record) => 'De pagina staat '.Company::CLAIM_DAYS.' dagen online met de melding dat het bedrijf nog niet meedoet, en verdwijnt daarna vanzelf. '
                .($record->site?->claimable_pages ? '' : 'Let op: deze site toont klaargezette pagina\'s nog niet.'))
            ->visible(fn (Company $record) => $record->package === null && $record->claimed_at === null && $record->mail_refused_at === null && ($record->users_count ?? $record->users()->count()) === 0)
            ->action(function (Company $record) {
                app(CompanyCrm::class)->prepareClaimPage($record);
                Notification::make()->title('Pagina klaargezet tot '.$record->claim_expires_at->format('d-m-Y'))->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VacanciesRelationManager::class,
            RelationManagers\InvoicesRelationManager::class,
            RelationManagers\ActivitiesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}
