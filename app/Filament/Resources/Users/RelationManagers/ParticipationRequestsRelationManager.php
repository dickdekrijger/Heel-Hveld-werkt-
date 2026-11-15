<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\ParticipationRequests\ParticipationRequestResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ParticipationRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'participationRequests';

    protected static ?string $title = 'Meedoen';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedHandRaised;

    public function table(Table $table): Table
    {
        return ParticipationRequestResource::table($table);
    }
}
