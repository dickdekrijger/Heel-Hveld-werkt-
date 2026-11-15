<?php

namespace App\Filament\Widgets;

use App\Models\Sector;
use Filament\Widgets\ChartWidget;

class VacanciesBySectorChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Actieve vacatures per sector';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $sectors = Sector::withCount(['vacancies' => fn ($query) => $query->live()])->get()->where('vacancies_count', '>', 0)->sortByDesc('vacancies_count')->values();

        return [
            'datasets' => [['label' => 'Vacatures', 'data' => $sectors->pluck('vacancies_count')->all(), 'backgroundColor' => '#6366f1', 'borderRadius' => 4]],
            'labels' => $sectors->pluck('name')->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
