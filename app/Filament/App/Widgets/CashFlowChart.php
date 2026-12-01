<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Widgets\Concerns\InteractsWithDashboardMonth;
use App\Services\FinanceService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class CashFlowChart extends ChartWidget
{
    use InteractsWithDashboardMonth;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 8;

    protected ?string $heading = 'Arus Kas 6 Bulan';

    protected ?string $description = 'Perbandingan pemasukan dan pengeluaran per bulan.';

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    protected function getData(): array
    {
        $month = $this->selectedMonth();
        $trend = collect(app(FinanceService::class)->monthlyTrend(6, $month));

        $this->description = 'Perbandingan pemasukan dan pengeluaran per bulan hingga '.$this->selectedMonthLabel().'.';

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => $trend->pluck('income')->all(),
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'pointBackgroundColor' => '#10B981',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $trend->pluck('expense')->all(),
                    'borderColor' => '#F43F5E',
                    'backgroundColor' => 'rgba(244, 63, 94, 0.10)',
                    'pointBackgroundColor' => '#F43F5E',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $trend->pluck('label')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array|RawJs|null
    {
        // Nested `RawJs` objects are not converted to JavaScript callbacks, because the
        // options array is JSON encoded as a whole. Returning `RawJs` for the complete
        // options object keeps the Chart.js callbacks callable, which also prevents the
        // chart from failing to initialize and staying stuck on its loading skeleton.
        return RawJs::make(<<<'JS'
            {
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(value),
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.15)',
                        },
                    },
                    x: {
                        grid: {
                            display: false,
                        },
                    },
                },
            }
        JS);
    }
}
