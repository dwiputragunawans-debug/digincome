<?php

namespace Database\Seeders;

use App\Enums\AccessStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Akun super admin untuk panel /admin.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@digincome.digipro-solution.com'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
                'is_super_admin' => true,
                'workspace_id' => null,
                'email_verified_at' => now(),
                'access_status' => AccessStatus::Active,
                'approved_at' => now(),
            ],
        );
    }
}
