<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Site;
use App\Services\CompanyCrm;
use App\Services\Geocoder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            static::onboardAction(),
            Action::make('changePackage')->label('Pakket wijzigen')->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
                ->visible(fn () => $this->record->package !== null)
                ->fillForm(fn () => ['package' => $this->record->package?->value, 'invoice' => true])
                ->schema([
                    Select::make('package')->label('Nieuw pakket')->required()
                        ->options(collect(Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label().' ('.$p->range().')'])),
                    Toggle::make('invoice')->label('Prorata-factuur maken bij een upgrade (concept)')->default(true),
                ])
                ->modalDescription('Vacatures gaan opnieuw langs het pakket: past het niet, dan gaan de nieuwste betaalde vacatures terug naar concept.')
                ->action(function (array $data) {
                    $result = app(CompanyCrm::class)->changePackage($this->record, Package::from($data['package']), (bool) $data['invoice']);
                    $this->refreshFormData(['package']);
                    Notification::make()->success()->title('Pakket gewijzigd')
                        ->body(collect([
                            $result['unpublished'] ? "{$result['unpublished']} vacatures terug naar concept." : null,
                            $result['invoice'] ? 'Prorata-factuur klaargezet als concept.' : null,
                        ])->filter()->implode(' ') ?: null)->send();
                }),
            Action::make('moveSite')->label('Naar andere site')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                ->schema([
                    Select::make('site_id')->label('Site')->required()->searchable()
                        ->options(fn () => Site::orderBy('name')->whereKeyNot($this->record->site_id)->pluck('name', 'id')),
                ])
                ->modalDescription('Vacatures en sollicitaties verhuizen mee.')
                ->action(function (array $data) {
                    app(CompanyCrm::class)->moveToSite($this->record, Site::findOrFail($data['site_id']));
                    $this->refreshFormData(['site_id']);
                    Notification::make()->success()->title('Verplaatst naar '.$this->record->fresh()->site->name)->send();
                }),
            ActionGroup::make([
                CompanyResource::testMailAction(),
                CompanyResource::inviteAction(),
                CompanyResource::prepareClaimAction(),
                Action::make('preview')->label('Voorbeeld')->icon(Heroicon::OutlinedEye)
                    ->url(fn () => $this->record->site?->url('/bedrijven/'.$this->record->slug), shouldOpenInNewTab: true),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ]),
        ];
    }

    public static function onboardAction(): Action
    {
        return Action::make('onboard')->label('Klant maken')->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn ($record) => $record->crm_status !== CrmStatus::Customer || $record->package === null)
            ->schema([
                Select::make('package')->label('Pakket')->required()
                    ->options(collect(Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label().($p->monthlyPrice() ? ' · € '.$p->monthlyPrice().' p/m' : ' · op aanvraag')])),
                DatePicker::make('start')->label('Ingangsdatum')->default(today())->required(),
                Toggle::make('free')->label('Gratis (geen factuur)'),
                Toggle::make('send')->label('Jaarfactuur direct versturen')->default(true)
                    ->helperText('Uit = de factuur blijft als concept staan bij Facturatie.'),
            ])
            ->modalHeading(fn ($record) => "{$record->name} klant maken")
            ->modalDescription('Het bedrijf wordt geverifieerd en gaat online, krijgt een account als dat er nog niet is, en ontvangt de jaarfactuur.')
            ->action(function (array $data, $record) {
                try {
                    $invoice = app(CompanyCrm::class)->makeCustomer($record, Package::from($data['package']), Carbon::parse($data['start']), (bool) $data['send'], (bool) $data['free']);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('Klant gemaakt, maar de factuur is niet verstuurd')->body($e->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title("{$record->name} is klant")
                    ->body($invoice ? 'Factuur '.($invoice->number ?? 'concept').' '.($invoice->mailed_at ? 'verstuurd.' : 'klaargezet.') : null)->send();
            });
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['postcode'] ?? null) !== $this->record->postcode && filled($data['postcode'] ?? null)) {
            if ($point = app(Geocoder::class)->locate($data['postcode'])) {
                $data['latitude'] = $point['lat'];
                $data['longitude'] = $point['lng'];
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $user = $this->record->users()->first();
        if ($user && $user->email !== $this->record->email && $this->record->email) {
            $user->update(['email' => $this->record->email]);
        }

        $password = $this->data['account_password'] ?? null;
        if ($password && ($user ??= app(CompanyCrm::class)->ensureAccount($this->record))) {
            $user->update(['password' => $password]);
        }
    }
}
