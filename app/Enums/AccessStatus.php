<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AccessStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Suspended => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pending => 'heroicon-o-clock',
            self::Active => 'heroicon-o-check-badge',
            self::Suspended => 'heroicon-o-no-symbol',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'Pendaftaran berhasil. Akses dashboard akan dibuka setelah disetujui admin.',
            self::Active => 'Akun aktif dan seluruh fitur dashboard dapat digunakan.',
            self::Suspended => 'Akses akun sedang ditangguhkan. Hubungi admin untuk membuka kembali.',
        };
    }
}
