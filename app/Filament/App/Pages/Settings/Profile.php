<?php

namespace App\Filament\App\Pages\Settings;

use Filament\Auth\Pages\EditProfile;
use Illuminate\Contracts\Support\Htmlable;

class Profile extends EditProfile
{
    protected static bool $isDiscovered = false;

    protected static ?string $title = 'Profil Saya';

    public function getSubheading(): string|Htmlable|null
    {
        return 'Perbarui nama, email, dan kata sandi akun Digincome kamu.';
    }
}
