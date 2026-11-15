<?php

namespace App\Filament\Resources\ParticipationOffers\Pages;

use App\Filament\Resources\ParticipationOffers\ParticipationOfferResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditParticipationOffer extends EditRecord
{
    protected static string $resource = ParticipationOfferResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
