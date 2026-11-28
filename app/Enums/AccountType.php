<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AccountType: string implements HasColor, HasIcon, HasLabel
{
    case Bank = 'bank';
    case Savings = 'savings';
    case EWallet = 'ewallet';
    case Cash = 'cash';
    case CreditCard = 'credit_card';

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
            self::Bank => 'Rekening Bank',
            self::Savings => 'Tabungan',
            self::EWallet => 'E-Wallet',
            self::Cash => 'Dompet Tunai',
            self::CreditCard => 'Kartu Kredit',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Bank => 'info',
            self::Savings => 'success',
            self::EWallet => 'primary',
            self::Cash => 'warning',
            self::CreditCard => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Bank => 'heroicon-o-building-library',
            self::Savings => 'heroicon-o-banknotes',
            self::EWallet => 'heroicon-o-device-phone-mobile',
            self::Cash => 'heroicon-o-wallet',
            self::CreditCard => 'heroicon-o-credit-card',
        };
    }

    public function isLiability(): bool
    {
        return $this === self::CreditCard;
    }
}
