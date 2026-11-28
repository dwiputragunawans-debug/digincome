<?php

namespace App\Filament\App\Pages\Settings;

use App\Enums\AppFeature;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class FeatureAccess extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationLabel = 'Hak Akses';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 20;

    protected static ?string $title = 'Hak Akses Fitur';

    protected static ?string $slug = 'settings/feature-access';

    protected string $view = 'filament.app.pages.feature-access';

    public function getSubheading(): string|Htmlable|null
    {
        return 'Fitur yang diaktifkan admin untuk akunmu. Fitur terkunci tidak bisa dibuka lewat menu maupun URL.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('contactAdmin')
                ->label('Hubungi Admin')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->url(fn (): string => 'mailto:'.config('digincome.support_email'))
                ->visible(fn (): bool => filled(config('digincome.support_email'))),
        ];
    }

    protected function getViewData(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return [
            'groups' => AppFeature::grouped(),
            'access' => $user->featureAccessMap(),
            'lockedCount' => count($user->lockedFeatures()),
            'total' => count(AppFeature::cases()),
            'supportEmail' => config('digincome.support_email'),
        ];
    }
}
