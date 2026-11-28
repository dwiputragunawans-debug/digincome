<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TransactionStatus: string implements HasColor, HasIcon, HasLabel
{
    case Completed = 'completed';
    case Pending = 'pending';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Completed => 'Selesai',
            self::Pending => 'Pending',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Pending => 'warning',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Completed => 'heroicon-o-check-circle',
            self::Pending => 'heroicon-o-clock',
            self::Cancelled => 'heroicon-o-x-circle',
        };
    }

    public function affectsBalance(): bool
    {
        return $this === self::Completed;
    }
}
