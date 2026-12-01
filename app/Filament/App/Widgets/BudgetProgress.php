<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Budgets\BudgetResource;
use App\Filament\App\Widgets\Concerns\InteractsWithDashboardMonth;
use App\Services\FinanceService;
use Filament\Widgets\Widget;

class BudgetProgress extends Widget
{
    use InteractsWithDashboardMonth;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 4;

    protected string $view = 'filament.app.widgets.budget-progress';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Budgets);
    }

    protected function getViewData(): array
    {
        $month = $this->selectedMonth();
        $budgets = collect(app(FinanceService::class)->budgetStats($month));

        return [
            'budgets' => $budgets->take(4),
            'total' => $budgets->count(),
            'monthLabel' => $this->selectedMonthLabel(),
            'manageUrl' => BudgetResource::getUrl('index'),
        ];
    }
}
