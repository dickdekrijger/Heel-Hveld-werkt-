<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn () => $this->record->is(auth()->user()))];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $makeAdmin = (bool) ($this->data['is_admin'] ?? false);

        // Je eigen beheerdersrechten kun je niet intrekken.
        if (! $makeAdmin && $this->record->is(auth()->user())) {
            Notification::make()->warning()->title('Je kunt je eigen beheerdersrechten niet intrekken.')->send();
            $makeAdmin = true;
        }

        $data['role'] = $makeAdmin ? Role::Admin : Role::Candidate;

        return $data;
    }
}
