<?php

namespace App\Filament\App\Pages;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Transactions\TransactionResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -10;

    public function getHeading(): string|Htmlable|null
    {
        return 'Ringkasan Keuangan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Selamat datang kembali, '.auth()->user()?->name.'. Ini kondisi keuanganmu per '
            .now()->locale('id')->translatedFormat('F Y').'.';
    }

    public function getColumns(): int|array
    {
        return 12;
    }

    public function content(Schema $schema): Schema
    {
        $locked = auth()->user()?->lockedFeatures() ?? [];

        if ($locked === []) {
            return parent::content($schema);
        }

        return $schema->components([
            Callout::make('Sebagian fitur terkunci')
                ->description('Admin belum mengaktifkan: '
                    .implode(', ', array_map(fn (AppFeature $feature): string => $feature->getLabel(), $locked))
                    .'. Buka menu Pengaturan → Hak Akses untuk melihat status izin.')
                ->color('warning')
                ->icon('heroicon-o-lock-closed'),
            ...parent::content($schema)->getComponents(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createTransaction')
                ->label('Tambah Transaksi')
                ->icon('heroicon-o-plus')
                ->url(TransactionResource::getUrl('create'))
                ->color('primary')
                ->visible(fn (): bool => (bool) auth()->user()?->canUseFeature(AppFeature::Transactions)),
        ];
    }
}
