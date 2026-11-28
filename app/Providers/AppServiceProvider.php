<?php

namespace App\Providers;

use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Authenticate::redirectUsing(
            fn (): string => Filament::getPanel('app')->getLoginUrl() ?? url('/app/login'),
        );

        // Di ponsel, baris tabel ditumpuk menjadi kartu agar semua kolom
        // (termasuk aksi) terbaca tanpa perlu menggeser tabel ke samping.
        Table::configureUsing(
            fn (Table $table): Table => $table->stackedOnMobile(),
        );
    }
}
