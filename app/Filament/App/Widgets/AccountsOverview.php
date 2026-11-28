<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Accounts\AccountResource;
use App\Services\FinanceService;
use Filament\Widgets\Widget;

class AccountsOverview extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 4;

    protected string $view = 'filament.app.widgets.accounts-overview';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Accounts);
    }

    protected function getViewData(): array
    {
        $rows = collect(app(FinanceService::class)->accountBalances());
        $summary = app(FinanceService::class)->summary();

        $cash = $rows->where('is_liability', false)->sum('balance');
        $debt = $rows->where('is_liability', true)->sum('balance');

        return [
            'rows' => $rows->take(4),
            'total' => $rows->count(),
            'cash' => $cash,
            'debt' => $debt,
            'summary' => $summary,
            'manageUrl' => AccountResource::getUrl('index'),
        ];
    }
}
