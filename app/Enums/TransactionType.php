<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TransactionType: string implements HasColor, HasIcon, HasLabel
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';

    /**
     * Normalisasi state form menjadi enum.
     *
     * Field dengan opsi enum menyimpan state sebagai enum, sedangkan field
     * dengan opsi array menyimpannya sebagai string. Helper ini menangani
     * keduanya agar perbandingan di form tidak salah tipe.
     */
    public static function fromState(mixed $state): ?self
    {
        if ($state instanceof self) {
            return $state;
        }

        return is_string($state) ? self::tryFrom($state) : null;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Income => 'Pemasukan',
            self::Expense => 'Pengeluaran',
            self::Transfer => 'Transfer',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Income => 'success',
            self::Expense => 'danger',
            self::Transfer => 'info',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Income => 'heroicon-o-arrow-down-left',
            self::Expense => 'heroicon-o-arrow-up-right',
            self::Transfer => 'heroicon-o-arrows-right-left',
        };
    }
}
