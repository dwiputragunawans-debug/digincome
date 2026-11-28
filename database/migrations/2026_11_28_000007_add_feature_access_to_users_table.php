<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur panel aplikasi yang bisa diaktifkan/dicabut admin per pengguna.
     *
     * @var array<int, string>
     */
    private array $features = [
        'transactions',
        'categories',
        'accounts',
        'budgets',
        'scheduled_transactions',
        'assets',
        'liabilities',
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('feature_access')->nullable()->after('approved_at');
        });

        // Pengguna lama tetap mendapat seluruh fitur seperti sebelum ada pembatasan.
        DB::table('users')
            ->where('is_super_admin', false)
            ->update([
                'feature_access' => json_encode(array_fill_keys($this->features, true)),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('feature_access');
        });
    }
};
