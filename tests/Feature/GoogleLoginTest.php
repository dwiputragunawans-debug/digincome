<?php

namespace Tests\Feature;

use App\Enums\AccessStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    public function test_login_page_shows_google_button_when_configured(): void
    {
        $this->get('/app/login')
            ->assertOk()
            ->assertSee('Masuk dengan Google');

        $this->get('/app/register')
            ->assertOk()
            ->assertSee('Daftar dengan Google');
    }

    public function test_redirect_sends_user_to_google_with_state_and_pkce(): void
    {
        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();

        $location = $response->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth', $location);
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame('http://localhost/auth/google/callback', $query['redirect_uri']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame('openid email profile', $query['scope']);
        $this->assertNotEmpty($query['state']);
        $this->assertNotEmpty($query['code_challenge']);
    }

    public function test_callback_creates_pending_user_with_workspace(): void
    {
        $this->fakeGoogleResponses([
            'sub' => 'google-user-1',
            'email' => 'newuser@example.com',
            'email_verified' => true,
            'name' => 'New Google User',
            'picture' => 'https://example.com/avatar.png',
        ]);

        $this->withSession([
            'google_oauth' => ['state' => 'valid-state', 'code_verifier' => 'valid-verifier'],
        ])->get(route('auth.google.callback', [
            'code' => 'authorization-code',
            'state' => 'valid-state',
        ]))->assertRedirect(route('account.status'));

        $user = User::query()->where('email', 'newuser@example.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-user-1', $user->google_id);
        $this->assertSame(AccessStatus::Pending, $user->access_status);
        $this->assertFalse($user->hasAccess());
        $this->assertNotNull($user->workspace_id);
        $this->assertNotNull($user->email_verified_at);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['code_verifier'] === 'valid-verifier'
            && $request['grant_type'] === 'authorization_code');
    }

    public function test_callback_links_existing_account_by_email(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com']);

        $this->fakeGoogleResponses([
            'sub' => 'google-user-2',
            'email' => 'existing@example.com',
            'email_verified' => true,
            'name' => 'Existing User',
        ]);

        $this->withSession([
            'google_oauth' => ['state' => 'state-2', 'code_verifier' => 'verifier-2'],
        ])->get(route('auth.google.callback', [
            'code' => 'code-2',
            'state' => 'state-2',
        ]))->assertRedirect('/app');

        $user->refresh();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-user-2', $user->google_id);
        $this->assertTrue($user->isApproved());
        $this->assertSame(1, User::query()->where('email', 'existing@example.com')->count());
    }

    public function test_callback_rejects_invalid_state(): void
    {
        Http::fake();

        $this->withSession([
            'google_oauth' => ['state' => 'expected-state', 'code_verifier' => 'verifier'],
        ])->get(route('auth.google.callback', [
            'code' => 'code',
            'state' => 'wrong-state',
        ]))
            ->assertRedirect(route('filament.app.auth.login'))
            ->assertSessionHas('google_error');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_rejects_unverified_google_email(): void
    {
        $this->fakeGoogleResponses([
            'sub' => 'google-user-3',
            'email' => 'unverified@example.com',
            'email_verified' => false,
            'name' => 'Unverified',
        ]);

        $this->withSession([
            'google_oauth' => ['state' => 'state-3', 'code_verifier' => 'verifier-3'],
        ])->get(route('auth.google.callback', [
            'code' => 'code-3',
            'state' => 'state-3',
        ]))
            ->assertRedirect(route('filament.app.auth.login'))
            ->assertSessionHas('google_error');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function fakeGoogleResponses(array $profile): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ]),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response($profile),
        ]);
    }
}
