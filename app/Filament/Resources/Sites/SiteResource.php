<?php

namespace App\Filament\Resources\Sites;

use App\Models\Site;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SiteResource extends Resource
{
    protected static ?string $model = Site::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'site';

    protected static ?string $pluralModelLabel = 'sites';

    protected static ?string $recordTitleAttribute = 'name';

    protected static function image(string $name, string $label, string $help, string $dir = 'sites'): FileUpload
    {
        return FileUpload::make($name)->label($label)->helperText($help)->image()->disk('public')->directory($dir)->maxSize(4096);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Site')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Algemeen')->icon(Heroicon::OutlinedGlobeAlt)->schema([
                    Section::make('Site')->columns(2)->schema([
                        TextInput::make('name')->label('Naam')->required()->placeholder('Heel Sliedrecht Werkt'),
                        TextInput::make('domain')->label('Domein')->required()->unique(ignoreRecord: true)->prefix('https://')
                            ->placeholder('heelsliedrechtwerkt.nl')->helperText('Zonder www; www. werkt automatisch ook.'),
                        TextInput::make('municipality')->label('Gemeente')->required(),
                        TextInput::make('province')->label('Provincie')->required(),
                        Select::make('place_kind')->label('Aanduiding van de plaats')->required()->options(Site::PLACE_KINDS)->default('dorp')
                            ->helperText('Bepaalt teksten als "uit ons dorp" of "uit onze stad".'),
                        TextInput::make('gtm_id')->label('Google Tag Manager-ID')->placeholder('GTM-XXXXXXX'),
                        Toggle::make('is_active')->label('Actief')->default(true)->helperText('Inactieve sites vallen terug op de standaardsite.'),
                        Toggle::make('claimable_pages')->label('Klaargezette bedrijfspagina\'s tonen')->default(false)
                            ->helperText('Aan = pagina\'s die we voor bedrijven klaarzetten staan tijdelijk online, met de melding dat het bedrijf nog niet meedoet. Ze komen niet in het bedrijvenoverzicht en niet in Google.'),
                    ]),
                    Section::make('Contact')->columns(2)->schema([
                        TextInput::make('email')->label('E-mailadres')->email(),
                        TextInput::make('mail_from')->label('Afzenderadres voor mail')->email()->helperText('Leeg = het standaard afzenderadres.'),
                        TextInput::make('phone')->label('Telefoonnummer'),
                        TextInput::make('street')->label('Straat en huisnummer'),
                        TextInput::make('postcode')->label('Postcode'),
                        TextInput::make('city')->label('Plaats'),
                        TextInput::make('walk_in_hours')->label('Inloopuren')->placeholder('di & do 9–12 uur'),
                        TextInput::make('municipality_contact')->label('Contact met de gemeente')
                            ->helperText('E-mailadres waar meedoen-aanvragen en aangeboden plekken heen gaan. Leeg = het e-mailadres hierboven.'),
                    ]),
                ]),
                Tab::make('Huisstijl')->icon(Heroicon::OutlinedSwatch)->schema([
                    Section::make('Huisstijl')->description('Leeg laten = de standaard van Heel Hardinxveld Werkt.')->columns(2)->schema([
                        ColorPicker::make('brand_color')->label('Merkkleur')
                            ->helperText('De kleur van knoppen, links en accenten, op de site en in de mail. Lichtere en donkerdere tinten worden hieruit afgeleid. Bij een lichte kleur zoals geel wordt de tekst op knoppen donker, en links een donkerdere tint van dezelfde kleur.'),
                        static::image('logo_path', 'Logo', 'Liggend logo, PNG. Komt in de kop, de footer en de mail.'),
                        static::image('favicon_path', 'Favicon', 'Vierkant, PNG of SVG, minstens 180 × 180.')->acceptedFileTypes(['image/png', 'image/svg+xml']),
                        static::image('coat_of_arms_path', 'Gemeentewapen', 'Vierkant, PNG of SVG. Staat op Meedoen naast "Samen met de gemeente". Leeg = geen wapen.')->acceptedFileTypes(['image/png', 'image/svg+xml']),
                    ]),
                    Section::make("Foto's")->description("Leeg laten = de standaardfoto's.")->columns(2)->schema(
                        collect(Site::PHOTOS)->map(fn ($label, $key) => static::image("photos.{$key}", $label, '', 'sites/photos'))->values()->all()
                    ),
                ]),
                Tab::make('Teksten')->icon(Heroicon::OutlinedDocumentText)->schema([
                    Section::make('Teksten')->description('Leeg laten = de standaardtekst, zoals grijs in het veld staat. {gemeente}, {site} en {ons_plaats} worden automatisch ingevuld.')->schema(
                        collect(Site::TEXTS)->map(fn ($def, $key) => Textarea::make("texts.{$key}")->label($def[0])->rows(2)->autosize()
                            ->placeholder(fn (?Site $record) => $record?->defaultText($key) ?? $def[1]))->values()->all()
                    ),
                ]),
                Tab::make('Partners')->icon(Heroicon::OutlinedUserGroup)->schema([
                    Section::make('Partners')->description('"Wie staan erachter" op de home en Over ons, en in de uitnodigingsmail (de eerste drie).')->schema([
                        Repeater::make('partners')->hiddenLabel()->collapsible()->reorderable()->cloneable()
                            ->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->addActionLabel('Partner toevoegen')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')->label('Naam')->required(),
                                TextInput::make('role')->label('Rol')->placeholder('Lokale partner'),
                                Textarea::make('description')->label('Omschrijving')->rows(2)->columnSpanFull(),
                                TextInput::make('website')->label('Website')->url(),
                                static::image('logo', 'Logo', 'Vierkant. PNG of SVG.', 'sites/partners'),
                                static::image('mail_logo', 'Logo voor e-mail', 'Alleen nodig als het logo een SVG is: mailclients tonen die niet. Vierkant PNG.', 'sites/partners'),
                                Toggle::make('in_footer')->label('Ook in de footer')->inline(false),
                                Textarea::make('footer_name')->label('Naam in de footer')->rows(2)
                                    ->helperText('Leeg = de naam hierboven. Een nieuwe regel wordt een regelafbreking.'),
                            ]),
                    ]),
                ]),
                Tab::make('Jortt')->icon(Heroicon::OutlinedBanknotes)->schema([
                    Section::make('Jortt')->columns(2)
                        ->description('Alleen nog voor oudere facturen: nieuwe facturen van alle sites komen in Jortt onder één handelsnaam (JORTT_TRADENAME in .env). Staat hier de oude handelsnaam van deze site, dan haalt de import die facturen ook op, zodat we zien wanneer ze betaald zijn.')
                        ->schema([
                            TextInput::make('jortt_tradename')->label('Handelsnaam')->helperText('Precies zoals in Jortt; hoofdletters maken niet uit.'),
                            TextInput::make('jortt_tradename_id')->label('Handelsnaam-ID')->helperText('Gaat voor op de naam en scheelt het opzoeken. "php artisan jortt:invoices --tradenames" toont de ID\'s.'),
                        ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->withCount('companies'))
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->sortable()->weight('medium'),
                TextColumn::make('domain')->label('Domein')->searchable()->url(fn (Site $record) => 'https://'.$record->domain, shouldOpenInNewTab: true),
                TextColumn::make('municipality')->label('Gemeente')->searchable()->sortable(),
                TextColumn::make('companies_count')->label('Bedrijven')->alignCenter()->sortable(),
                IconColumn::make('is_active')->label('Actief')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('visit')->label('Bezoeken')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Site $record) => 'https://'.$record->domain, shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSites::route('/'),
            'create' => Pages\CreateSite::route('/create'),
            'edit' => Pages\EditSite::route('/{record}/edit'),
        ];
    }
}
