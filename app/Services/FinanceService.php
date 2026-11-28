<?php

namespace App\Services;

use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Asset;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Liability;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class FinanceService
{
    /**
     * Saldo seluruh rekening, dihitung dari saldo awal + transaksi selesai.
     * Saldo kartu kredit yang positif berarti utang yang harus dibayar.
     *
     * @return array<int, array{account: Account, balance: float, is_liability: bool}>
     */
    public function accountBalances(): array
    {
        $accounts = Account::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $transactions = Transaction::query()
            ->where('status', TransactionStatus::Completed)
            ->get(['account_id', 'to_account_id', 'type', 'amount']);

        $balances = [];
        $liabilities = [];

        foreach ($accounts as $account) {
            $balances[$account->id] = (float) $account->initial_balance;
            $liabilities[$account->id] = $account->isLiability();
        }

        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->amount;

            if ($transaction->account_id && array_key_exists($transaction->account_id, $balances)) {
                $balances[$transaction->account_id] += $this->balanceDelta(
                    $liabilities[$transaction->account_id],
                    $transaction->type,
                    $amount,
                    outgoing: true,
                );
            }

            if ($transaction->to_account_id && array_key_exists($transaction->to_account_id, $balances)) {
                $balances[$transaction->to_account_id] += $this->balanceDelta(
                    $liabilities[$transaction->to_account_id],
                    $transaction->type,
                    $amount,
                    outgoing: false,
                );
            }
        }

        $result = [];

        foreach ($accounts as $account) {
            $result[$account->id] = [
                'account' => $account,
                'balance' => round($balances[$account->id], 2),
                'is_liability' => $liabilities[$account->id],
            ];
        }

        return $result;
    }

    public function accountBalance(Account $account): float
    {
        return $this->accountBalances()[$account->id]['balance']
            ?? (float) $account->initial_balance;
    }

    /**
     * Ringkasan arus kas bulanan, perubahan vs bulan lalu, dan kekayaan bersih.
     *
     * @return array<string, mixed>
     */
    public function summary(?CarbonInterface $month = null): array
    {
        $start = CarbonImmutable::instance($month ?? now())->startOfMonth();
        $end = $start->endOfMonth();
        $previousStart = $start->subMonthNoOverflow();
        $previousEnd = $previousStart->endOfMonth();

        $current = $this->totals($start, $end);
        $previous = $this->totals($previousStart, $previousEnd);

        $netCashFlow = $current['income'] - $current['expense'];
        $savingsRate = $current['income'] > 0
            ? ($netCashFlow / $current['income']) * 100
            : 0.0;

        $cash = 0.0;
        $creditCardDebt = 0.0;

        foreach ($this->accountBalances() as $row) {
            if ($row['is_liability']) {
                $creditCardDebt += max(0, $row['balance']);
            } else {
                $cash += $row['balance'];
            }
        }

        $otherAssets = (float) Asset::query()->sum('value');
        $otherLiabilities = (float) Liability::query()->sum('value');

        $totalAssets = $cash + $otherAssets;
        $totalLiabilities = $creditCardDebt + $otherLiabilities;

        $daysElapsed = match (true) {
            $start->isFuture() => 0,
            $end->isPast() => $end->day,
            default => max(now()->day, 1),
        };

        return [
            'month' => $start,
            'monthLabel' => $start->locale('id')->translatedFormat('F Y'),
            'income' => $current['income'],
            'expense' => $current['expense'],
            'netCashFlow' => $netCashFlow,
            'incomeChange' => $this->percentChange($current['income'], $previous['income']),
            'expenseChange' => $this->percentChange($current['expense'], $previous['expense']),
            'savingsRate' => round($savingsRate, 1),
            'dailyAverage' => $daysElapsed > 0 ? round($current['expense'] / $daysElapsed) : 0,
            'daysElapsed' => $daysElapsed,
            'totalCash' => $cash,
            'creditCardDebt' => $creditCardDebt,
            'otherAssets' => $otherAssets,
            'otherLiabilities' => $otherLiabilities,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'netWorth' => $totalAssets - $totalLiabilities,
        ];
    }

    /**
     * @return array{income: float, expense: float}
     */
    protected function totals(CarbonInterface $start, CarbonInterface $end): array
    {
        $rows = Transaction::query()
            ->where('status', TransactionStatus::Completed)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('type', [TransactionType::Income, TransactionType::Expense])
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            'income' => (float) ($rows[TransactionType::Income->value] ?? 0),
            'expense' => (float) ($rows[TransactionType::Expense->value] ?? 0),
        ];
    }

    protected function percentChange(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    protected function balanceDelta(bool $isLiability, TransactionType $type, float $amount, bool $outgoing): float
    {
        return match ($type) {
            TransactionType::Income => $isLiability ? -$amount : $amount,
            TransactionType::Expense => $isLiability ? $amount : -$amount,
            TransactionType::Transfer => $outgoing
                ? ($isLiability ? $amount : -$amount)
                : ($isLiability ? -$amount : $amount),
        };
    }

    /**
     * Tren pemasukan & pengeluaran beberapa bulan terakhir.
     *
     * @return array<int, array{label: string, income: float, expense: float}>
     */
    public function monthlyTrend(int $months = 6): array
    {
        $months = max(1, $months);
        $start = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow($months - 1);
        $end = CarbonImmutable::now()->endOfMonth();

        $series = [];
        $cursor = $start->copy();

        while ($cursor <= $end) {
            $series[$cursor->format('Y-m')] = [
                'label' => $cursor->locale('id')->translatedFormat('M'),
                'income' => 0.0,
                'expense' => 0.0,
            ];
            $cursor = $cursor->addMonthNoOverflow();
        }

        $transactions = Transaction::query()
            ->where('status', TransactionStatus::Completed)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('type', [TransactionType::Income, TransactionType::Expense])
            ->get(['type', 'amount', 'date']);

        foreach ($transactions as $transaction) {
            $key = $transaction->date->format('Y-m');

            if (! isset($series[$key])) {
                continue;
            }

            if ($transaction->type === TransactionType::Income) {
                $series[$key]['income'] += (float) $transaction->amount;
            } else {
                $series[$key]['expense'] += (float) $transaction->amount;
            }
        }

        return array_values($series);
    }

    /**
     * Progres anggaran per kategori untuk bulan tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function budgetStats(?CarbonInterface $month = null): array
    {
        $start = CarbonImmutable::instance($month ?? now())->startOfMonth();

        $budgets = Budget::query()
            ->with('category')
            ->where('year', $start->year)
            ->where('month', $start->month)
            ->whereHas('category', fn ($query) => $query->where('type', CategoryType::Expense))
            ->get();

        if ($budgets->isEmpty()) {
            return [];
        }

        $spent = Transaction::query()
            ->where('status', TransactionStatus::Completed)
            ->where('type', TransactionType::Expense)
            ->whereBetween('date', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->whereIn('category_id', $budgets->pluck('category_id'))
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return $budgets
            ->map(function (Budget $budget) use ($spent): array {
                $limit = (float) $budget->amount;
                $actual = (float) ($spent[$budget->category_id] ?? 0);
                $percentage = $limit > 0 ? ($actual / $limit) * 100 : 0.0;

                [$status, $color] = match (true) {
                    $percentage >= 100 => ['Melebihi Batas', 'danger'],
                    $percentage >= 90 => ['Mendekati Batas', 'warning'],
                    $percentage >= 70 => ['Perlu Perhatian', 'warning'],
                    default => ['Aman', 'success'],
                };

                return [
                    'budget' => $budget,
                    'category' => $budget->category,
                    'limit' => $limit,
                    'spent' => $actual,
                    'remaining' => $limit - $actual,
                    'percentage' => round($percentage, 1),
                    'status' => $status,
                    'color' => $color,
                ];
            })
            ->sortByDesc('percentage')
            ->values()
            ->all();
    }

    /**
     * Komposisi pengeluaran per kategori pada bulan tertentu.
     *
     * @return array{total: float, items: array<int, array<string, mixed>>}
     */
    public function categoryBreakdown(?CarbonInterface $month = null, int $limit = 5): array
    {
        $start = CarbonImmutable::instance($month ?? now())->startOfMonth();

        $rows = Transaction::query()
            ->where('status', TransactionStatus::Completed)
            ->where('type', TransactionType::Expense)
            ->whereBetween('date', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get();

        $total = (float) $rows->sum('total');
        $categories = Category::query()
            ->whereIn('id', $rows->pluck('category_id')->filter())
            ->get()
            ->keyBy('id');

        $items = $rows
            ->take($limit)
            ->map(function ($row) use ($categories, $total): array {
                $category = $row->category_id ? $categories->get($row->category_id) : null;

                return [
                    'name' => $category?->name ?? 'Tanpa Kategori',
                    'color' => $category?->color ?? '#94A3B8',
                    'icon' => $category?->icon ?? 'heroicon-o-question-mark-circle',
                    'amount' => (float) $row->total,
                    'percentage' => $total > 0 ? round(((float) $row->total / $total) * 100, 1) : 0.0,
                ];
            })
            ->values()
            ->all();

        if ($rows->count() > $limit) {
            $rest = (float) $rows->slice($limit)->sum('total');

            $items[] = [
                'name' => 'Lainnya',
                'color' => '#94A3B8',
                'icon' => 'heroicon-o-ellipsis-horizontal',
                'amount' => $rest,
                'percentage' => $total > 0 ? round(($rest / $total) * 100, 1) : 0.0,
            ];
        }

        return ['total' => $total, 'items' => $items];
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function recentTransactions(int $limit = 6): Collection
    {
        return Transaction::query()
            ->with(['category', 'account', 'toAccount'])
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, ScheduledTransaction>
     */
    public function upcomingScheduled(int $limit = 4): Collection
    {
        return ScheduledTransaction::query()
            ->with(['category', 'account'])
            ->where('is_active', true)
            ->orderBy('next_date')
            ->limit($limit)
            ->get();
    }
}
