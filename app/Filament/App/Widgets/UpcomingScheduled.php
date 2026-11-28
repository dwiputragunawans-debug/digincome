<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Resources\ScheduledTransactions\ScheduledTransactionResource;
use App\Services\FinanceService;
use Filament\Widgets\Widget;

class UpcomingScheduled extends Widget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 4;

    protected string $view = 'filament.app.widgets.upcoming-scheduled';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::ScheduledTransactions);
    }

    protected function getViewData(): array
    {
        return [
            'scheduled' => app(FinanceService::class)->upcomingScheduled(4),
            'manageUrl' => ScheduledTransactionResource::getUrl('index'),
        ];
    }
}
