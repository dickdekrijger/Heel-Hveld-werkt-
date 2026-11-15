<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Pages\FollowUpBoard;
use App\Filament\Resources\Companies\CompanyResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')->label('Opvolgbord')->icon(Heroicon::OutlinedViewColumns)->color('gray')->url(FollowUpBoard::getUrl()),
            CreateAction::make(),
        ];
    }
}
