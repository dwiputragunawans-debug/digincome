<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\License;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan Platform';

    /**
     * Lima kartu ringkasan: 1 kolom di ponsel, 2 di tablet, 3 mulai desktop
     * lebar agar judul kartu tidak terpotong oleh ukuran font baru.
     */
    protected int|array|null $columns = [
        'default' => 1,
        'sm' => 2,
        'xl' => 3,
    ];

    protected function getStats(): array
    {
        $totalWorkspaces = Workspace::query()->count();
        $activeWorkspaces = Workspace::query()->where('is_active', true)->count();
        $lifetimeWorkspaces = Workspace::query()->where('plan', 'lifetime')->count();
        $totalUsers = User::query()->where('is_super_admin', false)->count();
        $pendingUsers = User::query()->pending()->count();
        $activeLicenses = License::query()->where('status', 'active')->count();
        $revenue = (float) License::query()->where('status', 'active')->sum('amount');

        return [
            Stat::make('Total Workspace', (string) $totalWorkspaces)
                ->description($activeWorkspaces.' aktif · '.$lifetimeWorkspaces.' lifetime')
                ->descriptionIcon('heroicon-o-building-office-2')
                ->descriptionColor('gray')
                ->icon('heroicon-o-building-office-2')
                ->color('primary'),
            Stat::make('Pengguna Terdaftar', (string) $totalUsers)
                ->description('Pemilik workspace di panel aplikasi')
                ->descriptionIcon('heroicon-o-users')
                ->descriptionColor('gray')
                ->icon('heroicon-o-users')
                ->color('info')
                ->url(UserResource::getUrl('index')),
            Stat::make('Menunggu Persetujuan', (string) $pendingUsers)
                ->description('Pengguna yang belum dibuka aksesnya')
                ->descriptionIcon('heroicon-o-clock')
                ->descriptionColor($pendingUsers > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-shield-exclamation')
                ->color($pendingUsers > 0 ? 'warning' : 'gray')
                ->url(UserResource::getUrl('index')),
            Stat::make('Lisensi Aktif', (string) $activeLicenses)
                ->description('Lisensi lifetime yang sedang berlaku')
                ->descriptionIcon('heroicon-o-key')
                ->descriptionColor('success')
                ->icon('heroicon-o-key')
                ->color('success'),
            Stat::make('Pendapatan Lisensi', Money::idr($revenue))
                ->description('Akumulasi nominal lisensi aktif')
                ->descriptionIcon('heroicon-o-banknotes')
                ->descriptionColor('gray')
                ->icon('heroicon-o-banknotes')
                ->color('warning'),
        ];
    }
}
