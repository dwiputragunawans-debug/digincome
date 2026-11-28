<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\GoogleLoginSettings;
use App\Models\Setting;
use App\Models\User;
use App\Support\GoogleOAuth;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoogleSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    public function test_admin_settings_page_is_available_for_super_admin(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('filament.admin.pages.settings.google-login'))
            ->assertOk()
            ->assertSee('Kredensial OAuth Google')
            ->assertSee('Login Google belum aktif')
            ->assertSee('http://localhost/auth/google/callback');
    }

    public function test_saving_credentials_activates_google_login(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(GoogleLoginSettings::class)
            ->fillForm([
                'client_id' => 'admin-client-id',
                'client_secret' => 'admin-client-secret',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('admin-client-id', Setting::get(GoogleOAuth::CLIENT_ID_KEY));
        $this->assertSame('admin-client-secret', Setting::get(GoogleOAuth::CLIENT_SECRET_KEY));
        $this->assertTrue(GoogleOAuth::isConfigured());
        $this->assertSame('admin-client-id', GoogleOAuth::clientId());

        // Nilai tersimpan terenkripsi, bukan plaintext.
        $this->assertDatabaseMissing('settings', [
            'key' => GoogleOAuth::CLIENT_SECRET_KEY,
            'value' => 'admin-client-secret',
        ]);
    }

    public function test_google_buttons_become_active_after_saving_credentials(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(GoogleLoginSettings::class)
            ->fillForm([
                'client_id' => 'active-client-id',
                'client_secret' => 'active-client-secret',
            ])
            ->call('save');

        auth()->logout();

        $this->get('/app/login')
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertDontSee('Login Google belum aktif');

        $this->get('/app/register')
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertDontSee('Login Google belum aktif');
    }

    public function test_empty_secret_keeps_the_stored_secret(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(GoogleLoginSettings::class)
            ->fillForm([
                'client_id' => 'first-client-id',
                'client_secret' => 'first-client-secret',
            ])
            ->call('save');

        Livewire::test(GoogleLoginSettings::class)
            ->fillForm([
                'client_id' => 'second-client-id',
                'client_secret' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('second-client-id', GoogleOAuth::clientId());
        $this->assertSame('first-client-secret', GoogleOAuth::clientSecret());
        $this->assertTrue(GoogleOAuth::isConfigured());
    }

    public function test_admin_can_remove_stored_credentials(): void
    {
        $this->actingAs($this->superAdmin());

        Setting::set(GoogleOAuth::CLIENT_ID_KEY, 'stored-client-id');
        Setting::set(GoogleOAuth::CLIENT_SECRET_KEY, 'stored-client-secret');

        $this->assertTrue(GoogleOAuth::isConfigured());

        Livewire::test(GoogleLoginSettings::class)
            ->callAction('clearCredentials')
            ->assertHasNoActionErrors();

        $this->assertNull(Setting::get(GoogleOAuth::CLIENT_ID_KEY));
        $this->assertNull(Setting::get(GoogleOAuth::CLIENT_SECRET_KEY));
        $this->assertFalse(GoogleOAuth::isConfigured());
    }

    public function test_regular_user_cannot_open_admin_google_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('filament.admin.pages.settings.google-login'))
            ->assertForbidden();
    }

    public function test_google_redirect_uses_credentials_from_admin_settings(): void
    {
        Setting::set(GoogleOAuth::CLIENT_ID_KEY, 'saved-client-id');
        Setting::set(GoogleOAuth::CLIENT_SECRET_KEY, 'saved-client-secret');

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();

        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertSame('saved-client-id', $query['client_id']);
    }

    public function test_login_page_shows_inactive_google_button_when_not_configured(): void
    {
        $this->get('/app/login')
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee('Login Google belum aktif');

        $this->get('/app/register')
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee('Login Google belum aktif');
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'is_super_admin' => true,
            'workspace_id' => null,
        ]);
    }
}
