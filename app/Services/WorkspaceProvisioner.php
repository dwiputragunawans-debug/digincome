<?php

namespace App\Services;

use App\Enums\CategoryType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;

class WorkspaceProvisioner
{
    /**
     * Kategori bawaan untuk setiap workspace baru.
     *
     * @var array<int, array{name: string, type: string, icon: string, color: string}>
     */
    public const DEFAULT_CATEGORIES = [
        ['name' => 'Gaji', 'type' => CategoryType::Income->value, 'icon' => 'heroicon-o-briefcase', 'color' => '#10B981'],
        ['name' => 'Freelance', 'type' => CategoryType::Income->value, 'icon' => 'heroicon-o-computer-desktop', 'color' => '#0D9488'],
        ['name' => 'Investasi & Dividen', 'type' => CategoryType::Income->value, 'icon' => 'heroicon-o-arrow-trending-up', 'color' => '#F59E0B'],
        ['name' => 'Bonus & Hadiah', 'type' => CategoryType::Income->value, 'icon' => 'heroicon-o-gift', 'color' => '#D97706'],
        ['name' => 'Makanan & Minuman', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-cake', 'color' => '#F97316'],
        ['name' => 'Transportasi', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-truck', 'color' => '#64748B'],
        ['name' => 'Belanja & Kebutuhan', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-shopping-bag', 'color' => '#EC4899'],
        ['name' => 'Tagihan & Utilitas', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-bolt', 'color' => '#EAB308'],
        ['name' => 'Hiburan & Langganan', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-film', 'color' => '#F43F5E'],
        ['name' => 'Kesehatan', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-heart', 'color' => '#EF4444'],
        ['name' => 'Cicilan & Pinjaman', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-building-library', 'color' => '#475569'],
        ['name' => 'Pendidikan', 'type' => CategoryType::Expense->value, 'icon' => 'heroicon-o-academic-cap', 'color' => '#14B8A6'],
    ];

    /**
     * Buat workspace baru beserta kategori dan rekening awal untuk pengguna.
     */
    public static function provision(User $user, ?string $workspaceName = null): Workspace
    {
        $name = $workspaceName ?: 'Keuangan '.$user->name;

        $workspace = Workspace::query()->create([
            'name' => $name,
            'slug' => Workspace::makeUniqueSlug($name),
            'plan' => 'free',
            'is_active' => true,
        ]);

        $user->forceFill(['workspace_id' => $workspace->id])->save();

        self::seedDefaults($workspace);

        return $workspace;
    }

    public static function seedDefaults(Workspace $workspace): void
    {
        foreach (self::DEFAULT_CATEGORIES as $category) {
            Category::query()->create([
                'workspace_id' => $workspace->id,
                ...$category,
            ]);
        }

        Account::query()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Rekening Utama',
            'type' => 'bank',
            'provider' => 'Bank Lokal',
            'initial_balance' => 0,
            'color' => '#2563EB',
            'is_favorite' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }
}
