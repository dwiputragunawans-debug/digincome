<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccessStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GoogleOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    private const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v3/userinfo';

    private const SESSION_KEY = 'google_oauth';

    /**
     * Mulai alur OAuth Google (authorization code + PKCE).
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (! GoogleOAuth::isConfigured()) {
            return $this->loginError('Login Google belum dikonfigurasi. Hubungi admin.');
        }

        $state = Str::random(40);
        $codeVerifier = Str::random(64);

        $request->session()->put(self::SESSION_KEY, [
            'state' => $state,
            'code_verifier' => $codeVerifier,
        ]);

        $query = http_build_query([
            'client_id' => GoogleOAuth::clientId(),
            'redirect_uri' => GoogleOAuth::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $this->codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
            'access_type' => 'online',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away(self::AUTHORIZE_URL.'?'.$query);
    }

    /**
     * Tangani callback Google, lalu login atau daftarkan pengguna.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (! GoogleOAuth::isConfigured()) {
            return $this->loginError('Login Google belum dikonfigurasi. Hubungi admin.');
        }

        if ($request->filled('error')) {
            return $this->loginError('Login Google dibatalkan.');
        }

        $oauth = $request->session()->pull(self::SESSION_KEY);

        if (
            ! is_array($oauth) ||
            ! $request->filled('code') ||
            ! hash_equals((string) ($oauth['state'] ?? ''), (string) $request->query('state'))
        ) {
            return $this->loginError('Sesi login Google tidak valid. Silakan coba lagi.');
        }

        $tokenResponse = Http::asForm()
            ->acceptJson()
            ->post(self::TOKEN_URL, [
                'code' => $request->string('code')->toString(),
                'client_id' => GoogleOAuth::clientId(),
                'client_secret' => GoogleOAuth::clientSecret(),
                'redirect_uri' => GoogleOAuth::redirectUri(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $oauth['code_verifier'] ?? '',
            ]);

        $accessToken = $tokenResponse->json('access_token');

        if ($tokenResponse->failed() || ! is_string($accessToken) || $accessToken === '') {
            return $this->loginError('Gagal memverifikasi akun Google. Silakan coba lagi.');
        }

        $profileResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get(self::USERINFO_URL);

        if ($profileResponse->failed()) {
            return $this->loginError('Gagal mengambil data akun Google. Silakan coba lagi.');
        }

        $profile = $profileResponse->json();

        $googleId = (string) ($profile['sub'] ?? '');
        $email = Str::lower((string) ($profile['email'] ?? ''));
        $emailVerified = (bool) ($profile['email_verified'] ?? false);

        if ($googleId === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->loginError('Akun Google tidak mengirimkan email yang valid.');
        }

        if (! $emailVerified) {
            return $this->loginError('Email Google belum diverifikasi. Verifikasi dulu emailmu, lalu coba lagi.');
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($user !== null && filled($user->google_id) && $user->google_id !== $googleId) {
            return $this->loginError('Email ini sudah terhubung dengan akun Google lain.');
        }

        if ($user === null) {
            $user = User::query()->create([
                'name' => (string) ($profile['name'] ?? Str::before($email, '@')),
                'email' => $email,
                'password' => Str::password(32),
                'email_verified_at' => now(),
                'google_id' => $googleId,
                'avatar_url' => $profile['picture'] ?? null,
                'access_status' => AccessStatus::Pending,
            ]);
        } elseif (blank($user->google_id)) {
            $user->forceFill([
                'google_id' => $googleId,
                'avatar_url' => $user->avatar_url ?: ($profile['picture'] ?? null),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($user->is_super_admin) {
            return redirect()->intended('/admin');
        }

        if (! $user->hasAccess()) {
            return redirect()->route('account.status');
        }

        return redirect()->intended('/app');
    }

    private function codeChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    private function loginError(string $message): RedirectResponse
    {
        return redirect()
            ->route('filament.app.auth.login')
            ->with('google_error', $message);
    }
}
