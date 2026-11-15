<?php

namespace App\Filament\Pages;

use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Site;
use App\Services\CompanyCrm;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Throwable;
use UnitEnum;

/** Kanbanbord voor de opvolging van (voorbereide) bedrijven per site. */
class FollowUpBoard extends Page
{
    protected string $view = 'filament.pages.follow-up-board';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static string|UnitEnum|null $navigationGroup = 'Administratie';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Opvolgbord';

    protected static ?string $title = 'Opvolgbord';

    protected static ?string $slug = 'opvolgbord';

    public const PER_COLUMN = 40;

    #[Url(as: 'site')]
    public ?int $siteId = null;

    #[Url(as: 'zoek')]
    public string $search = '';

    #[Url(as: 'vacatures')]
    public string $vacancyFilter = 'all';

    public function mount(): void
    {
        $this->siteId ??= Site::default()->id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')->label('Naar de lijst')->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->url(fn () => CompanyResource::getUrl('index', ['filters' => ['site_id' => ['value' => $this->siteId]]])),
        ];
    }

    public function getSites(): array
    {
        return Site::orderByRaw('id = ? desc', [Site::default()->id])->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function baseQuery(): Builder
    {
        $term = trim($this->search);

        return Company::query()
            ->when($this->siteId, fn ($query) => $query->where('site_id', $this->siteId))
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->when($this->vacancyFilter === 'with', fn ($query) => $query->whereHas('vacancies', fn ($query) => $query->live()))
            ->when($this->vacancyFilter === 'without', fn ($query) => $query->whereDoesntHave('vacancies', fn ($query) => $query->live()));
    }

    /** @return list<array{status: CrmStatus, total: int, companies: Collection}> */
    public function getColumns(): array
    {
        $counts = $this->baseQuery()->toBase()->selectRaw('crm_status, count(*) as total')->groupBy('crm_status')->pluck('total', 'crm_status');

        return collect(CrmStatus::cases())->map(fn (CrmStatus $status) => [
            'status' => $status,
            'total' => (int) ($counts[$status->value] ?? 0),
            'companies' => $this->baseQuery()
                ->where('crm_status', $status)
                ->withCount(['vacancies as live_count' => fn ($query) => $query->live()])
                ->orderBy('board_position')->orderBy('name')
                ->limit(self::PER_COLUMN)
                ->get(),
        ])->all();
    }

    /** Aangeroepen bij slepen naar een andere kolom. */
    public function move(int $companyId, string $status): void
    {
        $company = Company::findOrFail($companyId);
        $target = CrmStatus::from($status);

        if ($company->crm_status === $target) {
            return;
        }

        // Klant worden gaat altijd met de onboarding (pakket + factuur).
        if ($target === CrmStatus::Customer && ($company->package === null || ! $company->is_verified)) {
            $this->mountAction('onboard', ['company' => $company->id]);

            return;
        }

        $from = $company->crm_status;
        $company->forceFill(['crm_status' => $target])->save();
        Activity::record('status', $company, "{$from->label()} → {$target->label()}");
    }

    public function onboardAction(): Action
    {
        return Action::make('onboard')
            ->modalHeading(fn (array $arguments) => (Company::find($arguments['company'] ?? 0)?->name ?? 'Bedrijf').' klant maken')
            ->modalDescription('Het bedrijf wordt geverifieerd en gaat online, krijgt een account als dat er nog niet is, en ontvangt de jaarfactuur.')
            ->modalSubmitActionLabel('Klant maken')
            ->schema([
                Select::make('package')->label('Pakket')->required()
                    ->options(collect(Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label().($p->monthlyPrice() ? ' · € '.$p->monthlyPrice().' p/m' : ' · op aanvraag')]))
                    ->default(Package::Small->value),
                DatePicker::make('start')->label('Ingangsdatum')->default(today())->required(),
                Toggle::make('free')->label('Gratis (geen factuur)'),
                Toggle::make('send')->label('Jaarfactuur direct versturen')->default(true),
            ])
            ->action(function (array $data, array $arguments) {
                $company = Company::findOrFail($arguments['company']);
                try {
                    $invoice = app(CompanyCrm::class)->makeCustomer($company, Package::from($data['package']), Carbon::parse($data['start']), (bool) $data['send'], (bool) $data['free']);
                    Notification::make()->success()->title("{$company->name} is klant")
                        ->body($invoice ? 'Factuur '.($invoice->number ?? 'concept').($invoice->mailed_at ? ' verstuurd.' : ' klaargezet.') : null)->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Onboarding niet afgerond')->body($e->getMessage())->send();
                }
            });
    }

    public function inviteAction(): Action
    {
        return Action::make('invite')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Uitnodiging mailen naar '.(Company::find($arguments['company'] ?? 0)?->name ?? 'bedrijf'))
            ->modalSubmitActionLabel('Versturen')
            ->action(function (array $arguments) {
                $company = Company::findOrFail($arguments['company']);
                try {
                    app(CompanyCrm::class)->invite($company);
                    Notification::make()->success()->title('Uitnodiging verstuurd')->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Niet verstuurd')->body($e->getMessage())->send();
                }
            });
    }

    public function editUrl(Company $company): string
    {
        return CompanyResource::getUrl('edit', ['record' => $company]);
    }
}
