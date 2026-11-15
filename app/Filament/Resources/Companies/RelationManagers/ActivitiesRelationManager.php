<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Logboek';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentList;

    public function table(Table $table): Table
    {
        return ActivityResource::table($table)->filters([]);
    }
}
