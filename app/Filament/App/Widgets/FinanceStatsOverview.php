<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Widgets\Concerns\InteractsWithDashboardMonth;
use App\Services\FinanceService;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceStatsOverview extends StatsOverviewWidget
{
    use InteractsWithDashboardMonth;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan';

    protected ?string $description = null;

    /**
     * Kartu statistik: 1 kolom di ponsel, 2 kolom di tablet, 4 kolom mulai
     * desktop lebar agar nominal rupiah tidak berdesakan.
     */
    protected int|array|null $columns = [
        'default' => 1,
        'sm' => 2,
        'xl' => 4,
    ];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    protected function getStats(): array
    {
        $month = $this->selectedMonth();
        $service = app(FinanceService::class);
        $summary = $service->summary($month);
        $trend = collect($service->monthlyTrend(6, $month));

        $this->heading = 'Ringkasan '.$summary['monthLabel'];
        $this->description = 'Perbandingan dengan bulan sebelumnya dan posisi kekayaan bersih saat ini.';

        [$incomeText, $incomeIcon, $incomeColor] = $this->trendMeta($summary['incomeChange'], upIsGood: true);
        [$expenseText, $expenseIcon, $expenseColor] = $this->trendMeta($summary['expenseChange'], upIsGood: false);

        return [
            Stat::make('Total Pemasukan', Money::idr($summary['income']))
                ->description($incomeText)
                ->descriptionIcon($incomeIcon)
                ->descriptionColor($incomeColor)
                ->icon('heroicon-o-arrow-down-left')
                ->color('success')
                ->chart($trend->pluck('income')->all())
                ->chartColor('success'),
            Stat::make('Total Pengeluaran', Money::idr($summary['expense']))
                ->description($expenseText)
                ->descriptionIcon($expenseIcon)
                ->descriptionColor($expenseColor)
                ->icon('heroicon-o-arrow-up-right')
                ->color('danger')
                ->chart($trend->pluck('expense')->all())
                ->chartColor('danger'),
            Stat::make('Arus Kas Bersih', Money::idr($summary['netCashFlow']))
                ->description('Rasio tabungan '.number_format($summary['savingsRate'], 1, ',', '.').'% dari pemasukan')
                ->descriptionIcon($summary['netCashFlow'] >= 0 ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-circle')
                ->descriptionColor($summary['netCashFlow'] >= 0 ? 'success' : 'danger')
                ->icon('heroicon-o-scale')
                ->color($summary['netCashFlow'] >= 0 ? 'success' : 'danger')
                ->chart($trend->map(fn (array $month): float => $month['income'] - $month['expense'])->all())
                ->chartColor($summary['netCashFlow'] >= 0 ? 'success' : 'danger'),
            Stat::make('Kekayaan Bersih', Money::idr($summary['netWorth']))
                ->description('Kas + aset − utang (posisi saat ini)')
                ->descriptionIcon('heroicon-o-chart-pie')
                ->descriptionColor('gray')
                ->icon('heroicon-o-chart-pie')
                ->color('primary'),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected function trendMeta(?float $change, bool $upIsGood): array
    {
        if ($change === null) {
            return ['Belum ada pembanding bulan lalu', 'heroicon-o-minus-small', 'gray'];
        }

        $isUp = $change >= 0;
        $isGood = $isUp === $upIsGood;

        return [
            ($isUp ? 'Naik ' : 'Turun ').number_format(abs($change), 1, ',', '.').'% dari bulan lalu',
            $isUp ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down',
            $isGood ? 'success' : 'danger',
        ];
    }
}
