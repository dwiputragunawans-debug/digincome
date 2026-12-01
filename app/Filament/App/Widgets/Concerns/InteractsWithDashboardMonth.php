<?php

namespace App\Filament\App\Widgets\Concerns;

use App\Support\Period;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Membaca filter bulan dari form filter dashboard (`filters.month`, format "Y-m").
 */
trait InteractsWithDashboardMonth
{
    use InteractsWithPageFilters;

    protected function selectedMonth(): CarbonImmutable
    {
        return Period::month($this->pageFilters['month'] ?? null);
    }

    protected function selectedMonthLabel(): string
    {
        return Period::label($this->selectedMonth());
    }
}
