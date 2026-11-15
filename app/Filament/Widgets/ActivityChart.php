<?php

namespace App\Filament\Widgets;

use App\Models\Application;
use App\Models\Vacancy;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class ActivityChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Sollicitaties en nieuwe vacatures';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['14' => 'Laatste 14 dagen', '30' => 'Laatste 30 dagen', '365' => 'Laatste 12 maanden'];
    }

    protected function getData(): array
    {
        $yearly = $this->filter === '365';
        $buckets = collect($yearly
            ? range(11, 0)
            : range((int) $this->filter - 1, 0))
            ->map(fn ($i) => $yearly ? now()->startOfMonth()->subMonths($i) : today()->subDays($i));

        $key = fn (Carbon $d) => $yearly ? $d->format('Y-m') : $d->format('Y-m-d');
        $from = $buckets->first();

        $apps = Application::where('is_spam', false)->where('created_at', '>=', $from)->pluck('created_at')->countBy(fn ($d) => $key($d));
        $vacs = Vacancy::whereNotNull('published_at')->where('published_at', '>=', $from)->pluck('published_at')->countBy(fn ($d) => $key($d));

        return [
            'datasets' => [
                ['label' => 'Sollicitaties', 'data' => $buckets->map(fn ($d) => $apps[$key($d)] ?? 0)->all(), 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99,102,241,.12)', 'fill' => true, 'tension' => .3],
                ['label' => 'Nieuwe vacatures', 'data' => $buckets->map(fn ($d) => $vacs[$key($d)] ?? 0)->all(), 'borderColor' => '#f59e0b', 'backgroundColor' => 'transparent', 'tension' => .3],
            ],
            'labels' => $buckets->map(fn ($d) => $yearly ? $d->locale('nl')->translatedFormat('M') : $d->format('d-m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
