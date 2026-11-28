<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar_url')->nullable()->after('google_id');
            $table->string('access_status', 20)->default('pending')->after('is_super_admin')->index();
            $table->timestamp('approved_at')->nullable()->after('access_status');
        });

        // Pengguna yang sudah ada sebelum fitur persetujuan tetap bisa masuk.
        DB::table('users')->update([
            'access_status' => 'active',
            'approved_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropIndex(['access_status']);
            $table->dropColumn(['google_id', 'avatar_url', 'access_status', 'approved_at']);
        });
    }
};
