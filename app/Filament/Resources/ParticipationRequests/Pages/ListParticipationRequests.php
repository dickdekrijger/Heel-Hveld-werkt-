<?php

namespace App\Filament\Resources\ParticipationRequests\Pages;

use App\Filament\Resources\ParticipationRequests\ParticipationRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListParticipationRequests extends ListRecords
{
    protected static string $resource = ParticipationRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
