<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditApplication extends EditRecord
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vacancy')->label(fn () => $this->record->vacancy?->title)->icon(Heroicon::OutlinedBriefcase)->color('gray')
                ->url(fn () => VacancyResource::getUrl('edit', ['record' => $this->record->vacancy_id])),
            DeleteAction::make(),
        ];
    }
}
