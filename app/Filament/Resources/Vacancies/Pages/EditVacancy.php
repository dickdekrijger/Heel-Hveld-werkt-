<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditVacancy extends EditRecord
{
    protected static string $resource = VacancyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('company')->label(fn () => $this->record->company?->name)->icon(Heroicon::OutlinedBuildingOffice2)->color('gray')
                ->url(fn () => CompanyResource::getUrl('edit', ['record' => $this->record->company_id])),
            Action::make('view')->label('Bekijken op de site')->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => $this->record->site?->url('/vacatures/'.$this->record->slug), shouldOpenInNewTab: true),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
