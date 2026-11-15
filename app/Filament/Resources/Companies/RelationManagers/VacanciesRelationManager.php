<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Enums\EmploymentType;
use App\Enums\VacancyStatus;
use App\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VacanciesRelationManager extends RelationManager
{
    protected static string $relationship = 'vacancies';

    protected static ?string $title = 'Vacatures';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBriefcase;

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->withCount('applications'))
            ->columns([
                TextColumn::make('title')->label('Functietitel')->searchable()->wrap(),
                TextColumn::make('employment_type')->label('Dienstverband')->formatStateUsing(fn (EmploymentType $state) => $state->label()),
                TextColumn::make('applications_count')->label('Reacties')->alignCenter(),
                TextColumn::make('published_at')->label('Gepubliceerd')->date('d-m-Y')->placeholder('–'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (VacancyStatus $state) => $state->label())->color(fn (VacancyStatus $state) => $state->color()),
            ])
            ->headerActions([
                Action::make('new')->label('Vacature aanmaken')->icon(Heroicon::OutlinedPlus)
                    ->url(fn () => VacancyResource::getUrl('create', ['company' => $this->getOwnerRecord()->id])),
            ])
            ->recordActions([
                Action::make('edit')->label('Bewerken')->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn ($record) => VacancyResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
