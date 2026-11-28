<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\AccessStatus;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UserStatsOverview extends StatsOverviewWidget
{
    /**
     * Hanya tampil sebagai widget header di halaman Pengguna, bukan di dashboard.
     */
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Statistik Pengguna';

    protected int|array|null $columns = [
        'default' => 1,
        'sm' => 2,
        'xl' => 4,
    ];

    protected function getStats(): array
    {
        $registered = User::query()->where('is_super_admin', false);

        $total = (clone $registered)->count();
        $pending = (clone $registered)->pending()->count();
        $active = (clone $registered)->approved()->count();
        $suspended = (clone $registered)->where('access_status', AccessStatus::Suspended->value)->count();
        $thisMonth = (clone $registered)->where('created_at', '>=', now()->startOfMonth())->count();

        return [
            Stat::make('Total Pengguna', (string) $total)
                ->description($thisMonth.' mendaftar bulan ini')
                ->descriptionIcon('heroicon-o-user-plus')
                ->descriptionColor('gray')
                ->icon('heroicon-o-users')
                ->color('info')
                ->url(UserResource::getUrl('index')),
            Stat::make('Menunggu Persetujuan', (string) $pending)
                ->description($pending > 0 ? 'Perlu ditinjau admin' : 'Tidak ada antrean')
                ->descriptionIcon('heroicon-o-clock')
                ->descriptionColor($pending > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-shield-exclamation')
                ->color($pending > 0 ? 'warning' : 'gray'),
            Stat::make('Aktif', (string) $active)
                ->description('Bisa memakai dashboard')
                ->descriptionIcon('heroicon-o-check-badge')
                ->descriptionColor('success')
                ->icon('heroicon-o-check-circle')
                ->color('success'),
            Stat::make('Ditangguhkan', (string) $suspended)
                ->description('Akses sedang dikunci')
                ->descriptionIcon('heroicon-o-no-symbol')
                ->descriptionColor($suspended > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-no-symbol')
                ->color($suspended > 0 ? 'danger' : 'gray'),
        ];
    }
}
