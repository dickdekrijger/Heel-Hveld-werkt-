<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Services\CompanyCrm;
use Filament\Resources\Pages\CreateRecord;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function afterCreate(): void
    {
        $password = $this->data['account_password'] ?? null;
        if ($password && ($user = app(CompanyCrm::class)->ensureAccount($this->record))) {
            $user->update(['password' => $password]);
        }
    }
}
