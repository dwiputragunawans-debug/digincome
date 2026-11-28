<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Services\FinanceService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class ExpenseBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 4;

    protected ?string $heading = 'Komposisi Pengeluaran';

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    protected function getData(): array
    {
        $breakdown = app(FinanceService::class)->categoryBreakdown();

        $this->description = 'Total pengeluaran bulan ini '.number_format($breakdown['total'], 0, ',', '.').' rupiah.';

        return [
            'datasets' => [
                [
                    'label' => 'Pengeluaran',
                    'data' => collect($breakdown['items'])->pluck('amount')->all(),
                    'backgroundColor' => collect($breakdown['items'])->pluck('color')->all(),
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => collect($breakdown['items'])->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array|RawJs|null
    {
        // Nested `RawJs` objects are not converted to JavaScript callbacks, because the
        // options array is JSON encoded as a whole. Returning `RawJs` for the complete
        // options object keeps the Chart.js callbacks callable.
        return RawJs::make(<<<'JS'
            {
                maintainAspectRatio: false,
                cutout: '68%',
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
                            label: (context) => `${context.label}: ${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.parsed)}`,
                        },
                    },
                },
            }
        JS);
    }

    public function getEmptyStateHeading(): string|Htmlable
    {
        return 'Belum ada pengeluaran';
    }

    public function getEmptyStateDescription(): string|Htmlable|null
    {
        return 'Catat pengeluaran bulan ini untuk melihat komposisi per kategori.';
    }

    public function getEmptyStateIcon(): string|\BackedEnum|Htmlable
    {
        return 'heroicon-o-chart-pie';
    }
}
