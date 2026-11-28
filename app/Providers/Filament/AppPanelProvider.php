<?php

namespace App\Providers\Filament;

use App\Enums\AppFeature;
use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Pages\Settings\FeatureAccess;
use App\Filament\App\Pages\Settings\Profile;
use App\Http\Middleware\EnsureAccountIsApproved;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->login()
            ->registration()
            ->passwordReset()
            ->profile(Profile::class, isSimple: false)
            ->brandName('Digincome')
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/theme.css')
            ->colors([
                'primary' => Color::Emerald,
                'success' => Color::Green,
                'info' => Color::Teal,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Keuangan')
                    ->icon('heroicon-o-banknotes'),
                NavigationGroup::make('Perencanaan')
                    ->icon('heroicon-o-calendar-days'),
                NavigationGroup::make('Kekayaan')
                    ->icon('heroicon-o-chart-pie'),
                NavigationGroup::make('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth'),
            ])
            ->navigationItems([
                NavigationItem::make('Profil Saya')
                    ->key('settings.profile')
                    ->group('Pengaturan')
                    ->icon('heroicon-o-user-circle')
                    ->sort(10)
                    ->url(fn (): string => filament()->getProfileUrl() ?? '#')
                    ->visible(fn (): bool => auth()->check()),
                NavigationItem::make('Kelola Pengguna')
                    ->key('settings.manage-users')
                    ->group('Pengaturan')
                    ->icon('heroicon-o-users')
                    ->sort(30)
                    ->url('/admin/users')
                    ->visible(fn (): bool => (bool) auth()->user()?->is_super_admin),
                ...$this->lockedFeatureNavigationItems(),
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets')
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.auth.google-login', ['label' => 'Masuk dengan Google']),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
                fn (): View => view('filament.auth.google-login', ['label' => 'Daftar dengan Google']),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAccountIsApproved::class,
            ], isPersistent: true);
    }

    /**
     * Menu fitur yang izinnya dicabut tetap terlihat dengan status terkunci,
     * sehingga pengguna tahu ke mana harus meminta akses.
     *
     * @return array<int, NavigationItem>
     */
    private function lockedFeatureNavigationItems(): array
    {
        return array_map(
            fn (AppFeature $feature): NavigationItem => NavigationItem::make($feature->getLabel())
                ->key('locked-feature.'.$feature->value)
                ->group($feature->getNavigationGroup())
                ->icon('heroicon-o-lock-closed')
                ->sort($feature->getNavigationSort())
                ->badge('Terkunci', 'gray')
                ->url(fn (): string => FeatureAccess::getUrl())
                ->visible(fn (): bool => auth()->check() && ! auth()->user()->canUseFeature($feature)),
            AppFeature::cases(),
        );
    }
}
