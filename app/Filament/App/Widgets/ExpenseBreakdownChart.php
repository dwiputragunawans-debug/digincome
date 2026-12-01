<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Widgets\Concerns\InteractsWithDashboardMonth;
use App\Services\FinanceService;
use App\Support\Money;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class ExpenseBreakdownChart extends ChartWidget
{
    use InteractsWithDashboardMonth;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 4;

    protected ?string $heading = 'Komposisi Pengeluaran';

    protected ?string $maxHeight = '300px';

    /**
     * @var array{total: float, items: array<int, array<string, mixed>>}|null
     */
    private ?array $breakdown = null;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    protected function getData(): array
    {
        $breakdown = $this->breakdown();

        $this->description = 'Total pengeluaran '.$this->selectedMonthLabel().' '.Money::idr($breakdown['total']).'.';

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
        return 'Catat pengeluaran '.$this->selectedMonthLabel().' untuk melihat komposisi per kategori.';
    }

    public function getEmptyStateIcon(): string|\BackedEnum|Htmlable
    {
        return 'heroicon-o-chart-pie';
    }

    /**
     * Grafik kosong ketika bulan yang dipilih tidak memiliki pengeluaran,
     * sehingga widget menampilkan empty state alih-alih kanvas kosong.
     */
    #[Unexposed]
    public function isEmpty(): bool
    {
        return $this->breakdown()['items'] === [];
    }

    /**
     * @return array{total: float, items: array<int, array<string, mixed>>}
     */
    private function breakdown(): array
    {
        return $this->breakdown ??= app(FinanceService::class)->categoryBreakdown($this->selectedMonth());
    }
}
