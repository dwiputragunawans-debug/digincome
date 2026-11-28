<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Budgets\BudgetResource;
use App\Services\FinanceService;
use Filament\Widgets\Widget;

class BudgetProgress extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 4;

    protected string $view = 'filament.app.widgets.budget-progress';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Budgets);
    }

    protected function getViewData(): array
    {
        $budgets = collect(app(FinanceService::class)->budgetStats());

        return [
            'budgets' => $budgets->take(4),
            'total' => $budgets->count(),
            'manageUrl' => BudgetResource::getUrl('index'),
        ];
    }
}
