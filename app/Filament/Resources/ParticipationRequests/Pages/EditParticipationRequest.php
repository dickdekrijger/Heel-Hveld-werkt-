<?php

namespace App\Filament\Resources\ParticipationRequests\Pages;

use App\Filament\Resources\ParticipationRequests\ParticipationRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditParticipationRequest extends EditRecord
{
    protected static string $resource = ParticipationRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
