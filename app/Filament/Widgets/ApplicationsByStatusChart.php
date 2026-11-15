<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Filament\Widgets\ChartWidget;

class ApplicationsByStatusChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Sollicitaties per status';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $counts = Application::where('is_spam', false)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $colors = ['new' => '#f59e0b', 'viewed' => '#a8a29e', 'invited' => '#0ea5e9', 'rejected' => '#ef4444', 'hired' => '#10b981'];

        return [
            'datasets' => [[
                'data' => collect(ApplicationStatus::cases())->map(fn ($s) => (int) ($counts[$s->value] ?? 0))->all(),
                'backgroundColor' => collect(ApplicationStatus::cases())->map(fn ($s) => $colors[$s->value])->all(),
            ]],
            'labels' => collect(ApplicationStatus::cases())->map->label()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
