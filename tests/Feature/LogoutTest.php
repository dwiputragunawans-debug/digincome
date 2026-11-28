<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_logout_shows_confirmation_instead_of_method_not_allowed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/app/logout')
            ->assertOk()
            ->assertSee('Keluar dari akun?')
            ->assertSee('Ya, keluar')
            ->assertSee($user->email);
    }

    public function test_post_logout_logs_the_user_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/app/logout')
            ->assertRedirect('/app/login');

        $this->assertGuest();
    }

    public function test_guest_get_logout_redirects_to_login(): void
    {
        $this->get('/app/logout')
            ->assertRedirect('/app/login');
    }
}
