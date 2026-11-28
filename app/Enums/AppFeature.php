<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AppFeature: string implements HasIcon, HasLabel
{
    case Transactions = 'transactions';
    case Categories = 'categories';
    case Accounts = 'accounts';
    case Budgets = 'budgets';
    case ScheduledTransactions = 'scheduled_transactions';
    case Assets = 'assets';
    case Liabilities = 'liabilities';

    public function getLabel(): string
    {
        return match ($this) {
            self::Transactions => 'Transaksi',
            self::Categories => 'Kategori',
            self::Accounts => 'Rekening',
            self::Budgets => 'Anggaran',
            self::ScheduledTransactions => 'Transaksi Rutin',
            self::Assets => 'Aset',
            self::Liabilities => 'Utang',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Transactions => 'heroicon-o-arrows-right-left',
            self::Categories => 'heroicon-o-tag',
            self::Accounts => 'heroicon-o-wallet',
            self::Budgets => 'heroicon-o-calculator',
            self::ScheduledTransactions => 'heroicon-o-arrow-path-rounded-square',
            self::Assets => 'heroicon-o-home-modern',
            self::Liabilities => 'heroicon-o-credit-card',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Transactions => 'Mencatat pemasukan, pengeluaran, dan transfer antar rekening.',
            self::Categories => 'Mengelola kategori pemasukan dan pengeluaran.',
            self::Accounts => 'Mengatur rekening bank, dompet digital, dan kas.',
            self::Budgets => 'Menetapkan batas belanja per kategori setiap bulan.',
            self::ScheduledTransactions => 'Menjadwalkan transaksi berulang seperti tagihan dan gaji.',
            self::Assets => 'Mencatat properti, kendaraan, dan investasi.',
            self::Liabilities => 'Memantau kartu kredit, pinjaman, dan cicilan.',
        };
    }

    public function getNavigationGroup(): string
    {
        return match ($this) {
            self::Transactions, self::Categories, self::Accounts => 'Keuangan',
            self::Budgets, self::ScheduledTransactions => 'Perencanaan',
            self::Assets, self::Liabilities => 'Kekayaan',
        };
    }

    public function getNavigationSort(): int
    {
        return match ($this) {
            self::Transactions => 1,
            self::Categories => 2,
            self::Accounts => 3,
            self::Budgets => 1,
            self::ScheduledTransactions => 2,
            self::Assets => 1,
            self::Liabilities => 2,
        };
    }

    public static function groupIcon(string $group): string
    {
        return match ($group) {
            'Keuangan' => 'heroicon-o-banknotes',
            'Perencanaan' => 'heroicon-o-calendar-days',
            'Kekayaan' => 'heroicon-o-chart-pie',
            default => 'heroicon-o-squares-2x2',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $feature): string => $feature->value, self::cases());
    }

    /**
     * @return array<string, bool>
     */
    public static function allEnabled(): array
    {
        return array_fill_keys(self::values(), true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $feature) {
            $options[$feature->value] = $feature->getLabel();
        }

        return $options;
    }

    /**
     * Fitur dikelompokkan sesuai grup navigasi panel aplikasi.
     *
     * @return array<string, array<int, self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $feature) {
            $groups[$feature->getNavigationGroup()][] = $feature;
        }

        return $groups;
    }
}
