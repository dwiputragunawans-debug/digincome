<?php

namespace Database\Seeders;

use App\Enums\AccessStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Asset;
use App\Models\Budget;
use App\Models\Liability;
use App\Models\License;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceProvisioner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DemoSeeder extends Seeder
{
    /**
     * Workspace demo dengan data contoh enam bulan terakhir.
     */
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => config('digincome.demo_email')],
            [
                'name' => 'Demo Digincome',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if ($user->is_super_admin || ! $user->isApproved()) {
            $user->forceFill([
                'is_super_admin' => false,
                'access_status' => AccessStatus::Active,
                'approved_at' => $user->approved_at ?? now(),
            ])->save();
        }

        $workspace = $user->workspace ?? WorkspaceProvisioner::provision($user, 'Demo Keuangan Pribadi');

        $workspace->forceFill([
            'plan' => 'lifetime',
            'is_active' => true,
            'licensed_at' => now(),
        ])->save();

        License::query()->updateOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $user->id],
            [
                'key' => 'DEMO-'.strtoupper(substr(md5($workspace->id.'-demo'), 0, 4))
                    .'-'.strtoupper(substr(md5($user->id.'-demo'), 0, 4))
                    .'-DEMO',
                'package' => 'lifetime',
                'amount' => config('digincome.price'),
                'status' => 'active',
                'activated_at' => now(),
                'note' => 'Lisensi workspace demo.',
            ],
        );

        $accounts = $this->seedAccounts($workspace);
        $categories = $workspace->categories()->get()->keyBy('name');

        $this->seedBudgets($workspace, $categories);
        $this->seedTransactions($workspace, $user, $accounts, $categories);
        $this->seedScheduled($workspace, $accounts, $categories);
        $this->seedWealth($workspace);
    }

    /**
     * @return array<string, Account>
     */
    protected function seedAccounts(Workspace $workspace): array
    {
        $definitions = [
            ['Rekening Utama', 'bank', 'Bank Central Asia', 18500000, '#0F766E', true, 1],
            ['Tabungan Darurat', 'savings', 'Bank Mandiri', 42000000, '#10B981', true, 2],
            ['Dompet Digital', 'ewallet', 'GoPay', 1350000, '#F59E0B', false, 3],
            ['Kartu Kredit', 'credit_card', 'Visa', 0, '#F43F5E', false, 4],
        ];

        $accounts = [];

        foreach ($definitions as [$name, $type, $provider, $balance, $color, $favorite, $order]) {
            $accounts[$name] = Account::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'name' => $name],
                [
                    'type' => $type,
                    'provider' => $provider,
                    'initial_balance' => $balance,
                    'color' => $color,
                    'is_favorite' => $favorite,
                    'is_active' => true,
                    'sort_order' => $order,
                ],
            );
        }

        return $accounts;
    }

    /**
     * @param  Collection<string, Category>  $categories
     */
    protected function seedBudgets(Workspace $workspace, $categories): void
    {
        $month = CarbonImmutable::now()->startOfMonth();
        $limits = [
            'Makanan & Minuman' => 2500000,
            'Transportasi' => 1200000,
            'Belanja & Kebutuhan' => 2000000,
            'Hiburan & Langganan' => 800000,
            'Tagihan & Utilitas' => 1500000,
        ];

        foreach ($limits as $name => $amount) {
            $category = $categories->get($name);

            if (! $category) {
                continue;
            }

            Budget::query()->updateOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'category_id' => $category->id,
                    'year' => $month->year,
                    'month' => $month->month,
                ],
                ['amount' => $amount],
            );
        }
    }

    /**
     * @param  array<string, Account>  $accounts
     * @param  Collection<string, Category>  $categories
     */
    protected function seedTransactions(Workspace $workspace, User $user, array $accounts, $categories): void
    {
        if (Transaction::query()->where('workspace_id', $workspace->id)->exists()) {
            return;
        }

        $main = $accounts['Rekening Utama'];
        $wallet = $accounts['Dompet Digital'];
        $card = $accounts['Kartu Kredit'];
        $savings = $accounts['Tabungan Darurat'];

        $expenseTemplate = [
            ['Makanan & Minuman', 'Belanja bahan makanan', 850000, 4, $wallet],
            ['Transportasi', 'Bensin & parkir', 480000, 6, $main],
            ['Belanja & Kebutuhan', 'Belanja bulanan', 1250000, 9, $main],
            ['Hiburan & Langganan', 'Langganan hiburan', 349000, 15, $card],
            ['Tagihan & Utilitas', 'Listrik & air', 685000, 18, $main],
            ['Kesehatan', 'Vitamin & olahraga', 275000, 21, $main],
            ['Pendidikan', 'Kursus online', 299000, 23, $card],
            ['Cicilan & Pinjaman', 'Cicilan motor', 750000, 5, $main],
            ['Makanan & Minuman', 'Makan siang tim', 320000, 12, $wallet],
            ['Makanan & Minuman', 'Kopi & camilan', 180000, 26, $wallet],
        ];

        for ($index = 0; $index < 6; $index++) {
            $month = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(5 - $index);

            $this->createTransaction($workspace, $user, [
                'account_id' => $main->id,
                'category_id' => $categories->get('Gaji')?->id,
                'type' => TransactionType::Income,
                'description' => 'Gaji bulanan',
                'amount' => 15000000 + ($index * 250000),
                'date' => $month->day(25)->toDateString(),
                'time' => '09:00:00',
            ]);

            if ($index % 2 === 0) {
                $this->createTransaction($workspace, $user, [
                    'account_id' => $main->id,
                    'category_id' => $categories->get('Freelance')?->id,
                    'type' => TransactionType::Income,
                    'description' => 'Proyek freelance',
                    'amount' => 2500000,
                    'date' => $month->day(10)->toDateString(),
                    'time' => '14:30:00',
                ]);
            }

            foreach ($expenseTemplate as $position => [$categoryName, $description, $amount, $day, $account]) {
                $this->createTransaction($workspace, $user, [
                    'account_id' => $account->id,
                    'category_id' => $categories->get($categoryName)?->id,
                    'type' => TransactionType::Expense,
                    'description' => $description,
                    'amount' => $amount + ($index * 15000) + ($position * 5000),
                    'date' => $month->day($day)->toDateString(),
                    'time' => sprintf('%02d:%02d:00', 8 + ($position % 10), ($position * 7) % 60),
                ]);
            }

            $this->createTransaction($workspace, $user, [
                'account_id' => $main->id,
                'to_account_id' => $savings->id,
                'type' => TransactionType::Transfer,
                'description' => 'Transfer ke tabungan',
                'amount' => 2000000,
                'date' => $month->day(26)->toDateString(),
                'time' => '20:15:00',
            ]);
        }

        $recent = [
            ['Makanan & Minuman', 'Makan siang tim', 185000, 0, $wallet, TransactionType::Expense],
            ['Belanja & Kebutuhan', 'Belanja mingguan', 412000, 1, $main, TransactionType::Expense],
            ['Transportasi', 'Isi bensin', 150000, 2, $main, TransactionType::Expense],
            ['Freelance', 'Proyek desain landing page', 2750000, 3, $main, TransactionType::Income],
        ];

        foreach ($recent as $offset => [$categoryName, $description, $amount, $daysAgo, $account, $type]) {
            $this->createTransaction($workspace, $user, [
                'account_id' => $account->id,
                'category_id' => $categories->get($categoryName)?->id,
                'type' => $type,
                'description' => $description,
                'amount' => $amount,
                'date' => CarbonImmutable::now()->subDays($daysAgo)->toDateString(),
                'time' => sprintf('%02d:%02d:00', 10 + $offset, 15 + ($offset * 10)),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createTransaction(Workspace $workspace, User $user, array $attributes): void
    {
        Transaction::query()->create([
            ...$attributes,
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'status' => TransactionStatus::Completed,
        ]);
    }

    /**
     * @param  array<string, Account>  $accounts
     * @param  Collection<string, Category>  $categories
     */
    protected function seedScheduled(Workspace $workspace, array $accounts, $categories): void
    {
        $main = $accounts['Rekening Utama'];
        $card = $accounts['Kartu Kredit'];
        $today = CarbonImmutable::now();

        $definitions = [
            [
                'description' => 'Gaji bulanan',
                'category_id' => $categories->get('Gaji')?->id,
                'account_id' => $main->id,
                'type' => TransactionType::Income,
                'amount' => 15000000,
                'frequency' => 'monthly',
                'next_date' => $today->day(25)->isPast() || $today->day === 25
                    ? $today->addMonthNoOverflow()->day(25)
                    : $today->day(25),
            ],
            [
                'description' => 'Langganan streaming',
                'category_id' => $categories->get('Hiburan & Langganan')?->id,
                'account_id' => $card->id,
                'type' => TransactionType::Expense,
                'amount' => 186000,
                'frequency' => 'monthly',
                'next_date' => $today->addDays(6),
            ],
            [
                'description' => 'Cicilan motor',
                'category_id' => $categories->get('Cicilan & Pinjaman')?->id,
                'account_id' => $main->id,
                'type' => TransactionType::Expense,
                'amount' => 750000,
                'frequency' => 'monthly',
                'next_date' => $today->addDays(9),
            ],
            [
                'description' => 'Internet rumah',
                'category_id' => $categories->get('Tagihan & Utilitas')?->id,
                'account_id' => $main->id,
                'type' => TransactionType::Expense,
                'amount' => 450000,
                'frequency' => 'monthly',
                'next_date' => $today->addDays(13),
            ],
        ];

        foreach ($definitions as $definition) {
            ScheduledTransaction::query()->updateOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'description' => $definition['description'],
                ],
                [
                    ...$definition,
                    'next_date' => $definition['next_date']->toDateString(),
                    'is_active' => true,
                ],
            );
        }
    }

    protected function seedWealth(Workspace $workspace): void
    {
        $assets = [
            ['Reksa Dana Pasar Uang', 'Investasi', 35000000, 'Dana darurat produktif.'],
            ['Emas Antam', 'Logam Mulia', 12500000, 'Penyimpan nilai jangka panjang.'],
            ['Motor Harian', 'Kendaraan', 18000000, 'Transportasi sehari-hari.'],
        ];

        foreach ($assets as [$name, $type, $value, $note]) {
            Asset::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'name' => $name],
                ['type' => $type, 'value' => $value, 'note' => $note],
            );
        }

        Liability::query()->updateOrCreate(
            ['workspace_id' => $workspace->id, 'name' => 'Sisa cicilan motor'],
            [
                'type' => 'Cicilan',
                'value' => 8250000,
                'note' => 'Tenor 12 bulan, sisa 11 bulan.',
            ],
        );
    }
}
