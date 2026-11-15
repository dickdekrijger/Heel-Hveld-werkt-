<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class RevenueStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = null;

    protected function getStats(): array
    {
        $eur = fn ($v) => Number::currency((float) $v, 'EUR', 'nl');
        $billed = fn () => Invoice::query()->whereIn('status', [InvoiceStatus::Open, InvoiceStatus::Paid, InvoiceStatus::Credited]);

        $thisYear = (float) $billed()->whereBetween('invoice_date', [now()->startOfYear(), now()])->sum('total');
        $lastYear = (float) $billed()->whereBetween('invoice_date', [now()->subYear()->startOfYear(), now()->subYear()])->sum('total');
        $change = $lastYear > 0 ? round(($thisYear - $lastYear) / $lastYear * 100) : null;

        $paid = Invoice::where('status', InvoiceStatus::Paid)->whereYear('invoice_date', now()->year)->whereNull('credits_invoice_id');
        $open = Invoice::where('status', InvoiceStatus::Open);
        $overdue = Invoice::overdue()->count();

        return [
            Stat::make('Omzet', $eur($thisYear))
                ->description($change === null ? 'Geen omzet in dezelfde periode vorig jaar' : ($change >= 0 ? '+' : '').$change.'% t.o.v. vorig jaar')
                ->descriptionIcon($change !== null && $change < 0 ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up')
                ->color($change !== null && $change < 0 ? 'danger' : 'success'),
            Stat::make('Betaald', $eur((clone $paid)->sum('total')))
                ->description((clone $paid)->count().' facturen'),
            Stat::make('Openstaand', $eur((clone $open)->sum('total')))
                ->description($overdue ? "{$overdue} facturen vervallen" : (clone $open)->count().' facturen')
                ->color($overdue ? 'danger' : 'gray')
                ->url(InvoiceResource::getUrl('index', ['filters' => ['overdue' => ['isActive' => true]]])),
        ];
    }
}
