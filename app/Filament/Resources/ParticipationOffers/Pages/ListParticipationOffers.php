<?php

namespace App\Filament\Resources\ParticipationOffers\Pages;

use App\Filament\Resources\ParticipationOffers\ParticipationOfferResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListParticipationOffers extends ListRecords
{
    protected static string $resource = ParticipationOfferResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
