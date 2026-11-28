<?php

namespace Database\Factories;

use App\Enums\AccessStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'access_status' => AccessStatus::Active,
            'approved_at' => now(),
            'is_super_admin' => false,
        ];
    }

    /**
     * Indicate that the user is waiting for admin approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_status' => AccessStatus::Pending,
            'approved_at' => null,
        ]);
    }

    /**
     * Indicate that the user's access is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_status' => AccessStatus::Suspended,
            'approved_at' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
