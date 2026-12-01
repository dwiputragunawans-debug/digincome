<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Widgets\AccountsOverview;
use App\Filament\App\Widgets\BudgetProgress;
use App\Filament\App\Widgets\CashFlowChart;
use App\Filament\App\Widgets\ExpenseBreakdownChart;
use App\Filament\App\Widgets\FinanceStatsOverview;
use App\Filament\App\Widgets\RecentTransactionsTable;
use App\Filament\App\Widgets\UpcomingScheduled;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\Money;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardMonthFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('app'));

        $this->actingAs(User::factory()->create());
    }

    public function test_available_months_only_contains_the_current_month_when_there_is_no_data(): void
    {
        $months = app(FinanceService::class)->availableMonths();

        $current = CarbonImmutable::now()->startOfMonth();

        $this->assertSame(
            [Period::value($current) => Period::label($current)],
            $months,
        );
    }

    public function test_available_months_covers_every_month_between_the_oldest_and_latest_transaction(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $oldest = $current->subMonthsNoOverflow(2);

        $this->createTransaction(TransactionType::Income, 5_000_000, $current);
        $this->createTransaction(TransactionType::Expense, 250_000, $oldest);

        $months = app(FinanceService::class)->availableMonths();

        $this->assertSame(
            [
                Period::value($current),
                Period::value($current->subMonthNoOverflow()),
                Period::value($oldest),
            ],
            array_keys($months),
        );

        $this->assertSame(Period::label($oldest), $months[Period::value($oldest)]);
    }

    public function test_summary_and_charts_follow_the_selected_month(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        $this->createTransaction(TransactionType::Income, 5_000_000, $current);
        $this->createTransaction(TransactionType::Income, 3_000_000, $past);
        $this->createTransaction(TransactionType::Expense, 750_000, $past);

        $summary = app(FinanceService::class)->summary($past);

        $this->assertSame(3_000_000.0, $summary['income']);
        $this->assertSame(750_000.0, $summary['expense']);
        $this->assertSame(2_250_000.0, $summary['netCashFlow']);
        $this->assertSame(Period::label($past), $summary['monthLabel']);
    }

    public function test_dashboard_page_shows_the_period_picker(): void
    {
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSee('Periode')
            ->assertSee(Period::label(CarbonImmutable::now()))
            ->set('filters.month', Period::value(CarbonImmutable::now()->subMonthsNoOverflow(2)))
            ->assertSee('Ini ringkasan keuanganmu per '.Period::label(CarbonImmutable::now()->subMonthsNoOverflow(2)));
    }

    public function test_stats_overview_uses_the_month_from_the_page_filter(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        $this->createTransaction(TransactionType::Income, 5_000_000, $current);
        $this->createTransaction(TransactionType::Income, 3_000_000, $past);

        Livewire::test(FinanceStatsOverview::class)
            ->assertSee('Ringkasan '.Period::label($current))
            ->assertSee(Money::idr(5_000_000));

        Livewire::test(FinanceStatsOverview::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertSee('Ringkasan '.Period::label($past))
            ->assertSee(Money::idr(3_000_000));
    }

    public function test_expense_breakdown_uses_the_month_from_the_page_filter(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        $this->createTransaction(TransactionType::Expense, 750_000, $past);

        Livewire::test(ExpenseBreakdownChart::class)
            ->assertSee('Total pengeluaran '.Period::label($current));

        Livewire::test(ExpenseBreakdownChart::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertSee('Total pengeluaran '.Period::label($past));
    }

    public function test_recent_transactions_table_lists_only_the_selected_month(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        $pastTransaction = $this->createTransaction(TransactionType::Income, 3_000_000, $past);
        $currentTransaction = $this->createTransaction(TransactionType::Expense, 100_000, $current);

        Livewire::test(RecentTransactionsTable::class)
            ->assertCanSeeTableRecords([$currentTransaction])
            ->assertCanNotSeeTableRecords([$pastTransaction]);

        Livewire::test(RecentTransactionsTable::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertCanSeeTableRecords([$pastTransaction])
            ->assertCanNotSeeTableRecords([$currentTransaction])
            ->assertSee('Enam transaksi terakhir pada '.Period::label($past).'.');
    }

    public function test_dashboard_page_passes_the_selected_month_to_every_lazy_widget(): void
    {
        $past = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(2);

        $response = $this->get('/app?'.http_build_query(['filters' => ['month' => Period::value($past)]]))
            ->assertOk()
            ->assertSee('Ini ringkasan keuanganmu per '.Period::label($past).'.');

        $snapshots = $this->lazyWidgetSnapshots($response->getContent());

        $monthAwareWidgets = [
            FinanceStatsOverview::class,
            CashFlowChart::class,
            ExpenseBreakdownChart::class,
            BudgetProgress::class,
            RecentTransactionsTable::class,
        ];

        foreach ($monthAwareWidgets as $widget) {
            $this->assertArrayHasKey($widget, $snapshots, "Widget {$widget} tidak dirender di dashboard.");

            $this->assertSame(
                ['month' => Period::value($past)],
                $snapshots[$widget]['data']['pageFilters'][0] ?? null,
                "Widget {$widget} tidak menerima bulan terpilih dari filter dashboard.",
            );
        }

        // Widget ini sengaja tidak mengikuti filter periode, jadi tidak boleh menerima `pageFilters`.
        foreach ([AccountsOverview::class, UpcomingScheduled::class] as $widget) {
            $this->assertArrayHasKey($widget, $snapshots, "Widget {$widget} tidak dirender di dashboard.");

            $this->assertArrayNotHasKey(
                'pageFilters',
                $snapshots[$widget]['data'],
                "Widget {$widget} seharusnya tidak mengikuti filter periode.",
            );
        }
    }

    public function test_invalid_month_filter_falls_back_to_the_current_month(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();

        $this->assertTrue(Period::month('2026-13')->equalTo($current));
        $this->assertTrue(Period::month('bukan-bulan')->equalTo($current));
        $this->assertTrue(Period::month(null)->equalTo($current));
    }

    public function test_available_months_includes_months_that_only_have_budgets(): void
    {
        $budgetMonth = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(3);

        $this->createBudget($budgetMonth, 1_000_000);

        $months = app(FinanceService::class)->availableMonths();

        $this->assertArrayHasKey(Period::value($budgetMonth), $months);
        $this->assertSame(Period::label($budgetMonth), $months[Period::value($budgetMonth)]);
    }

    public function test_budget_progress_uses_the_month_from_the_page_filter(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        $currentBudget = $this->createBudget($current, 2_000_000);
        $pastBudget = $this->createBudget($past, 1_000_000);

        $this->createTransaction(TransactionType::Expense, 250_000, $past, $pastBudget->category_id);
        $this->createTransaction(TransactionType::Expense, 400_000, $current, $currentBudget->category_id);

        Livewire::test(BudgetProgress::class)
            ->assertSee('Anggaran '.Period::label($current))
            ->assertSee(Money::idr(2_000_000))
            ->assertSee(Money::idr(400_000));

        Livewire::test(BudgetProgress::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertSee('Anggaran '.Period::label($past))
            ->assertSee(Money::idr(1_000_000))
            ->assertSee(Money::idr(250_000));
    }

    public function test_cash_flow_chart_ends_at_the_month_from_the_page_filter(): void
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $past = $current->subMonthsNoOverflow(2);

        Livewire::test(CashFlowChart::class)
            ->assertSee('hingga '.Period::label($current));

        Livewire::test(CashFlowChart::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertOk()
            ->assertSee('hingga '.Period::label($past));
    }

    public function test_expense_breakdown_shows_an_empty_state_for_a_month_without_expenses(): void
    {
        $past = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(2);

        Livewire::test(ExpenseBreakdownChart::class, ['pageFilters' => ['month' => Period::value($past)]])
            ->assertSee('Belum ada pengeluaran')
            ->assertSee('Catat pengeluaran '.Period::label($past));
    }

    public function test_recent_transactions_service_respects_the_month(): void
    {
        $past = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(2);

        $pastTransaction = $this->createTransaction(TransactionType::Income, 3_000_000, $past);
        $currentTransaction = $this->createTransaction(TransactionType::Expense, 100_000, CarbonImmutable::now()->startOfMonth());

        $records = app(FinanceService::class)->recentTransactions(6, $past);

        $this->assertSame([$pastTransaction->getKey()], $records->pluck('id')->all());
        $this->assertNotContains($currentTransaction->getKey(), $records->pluck('id')->all());
    }

    /**
     * Mengambil snapshot Livewire setiap widget yang di-render di dashboard.
     *
     * Widget dimuat secara lazy, jadi satu-satunya cara memastikan filter periode
     * benar-benar sampai ke widget adalah membaca snapshot-nya langsung.
     *
     * @return array<string, array<string, mixed>>
     */
    private function lazyWidgetSnapshots(string $html): array
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        $snapshots = [];

        foreach ($matches[1] as $encoded) {
            $snapshot = json_decode(html_entity_decode($encoded, ENT_QUOTES), true);

            $name = $snapshot['memo']['name'] ?? null;

            if (is_string($name) && str_starts_with($name, 'App\\Filament\\App\\Widgets\\')) {
                $snapshots[$name] = $snapshot;
            }
        }

        return $snapshots;
    }

    private function createTransaction(TransactionType $type, float $amount, CarbonImmutable $date, ?int $categoryId = null): Transaction
    {
        $account = Account::query()->firstOrFail();

        $category = $categoryId
            ? Category::query()->findOrFail($categoryId)
            : Category::query()
                ->where('type', $type === TransactionType::Income
                    ? CategoryType::Income->value
                    : CategoryType::Expense->value)
                ->firstOrFail();

        return Transaction::query()->create([
            'account_id' => $account->getKey(),
            'category_id' => $category->getKey(),
            'type' => $type->value,
            'description' => $type === TransactionType::Income ? 'Pemasukan '.$date->format('Y-m') : 'Pengeluaran '.$date->format('Y-m'),
            'amount' => $amount,
            'date' => $date->toDateString(),
            'time' => '09:00',
            'status' => TransactionStatus::Completed->value,
        ]);
    }

    private function createBudget(CarbonImmutable $month, float $amount): Budget
    {
        return Budget::query()->create([
            'category_id' => Category::query()
                ->where('type', CategoryType::Expense->value)
                ->firstOrFail()
                ->getKey(),
            'year' => $month->year,
            'month' => $month->month,
            'amount' => $amount,
        ]);
    }
}
