<?php

namespace App\Support;

use App\Models\Setting;

final class GoogleOAuth
{
    public const CLIENT_ID_KEY = 'google_client_id';

    public const CLIENT_SECRET_KEY = 'google_client_secret';

    /**
     * Client ID dari pengaturan admin, fallback ke konfigurasi .env.
     */
    public static function clientId(): ?string
    {
        return self::resolve(self::CLIENT_ID_KEY, config('services.google.client_id'));
    }

    /**
     * Client secret dari pengaturan admin, fallback ke konfigurasi .env.
     */
    public static function clientSecret(): ?string
    {
        return self::resolve(self::CLIENT_SECRET_KEY, config('services.google.client_secret'));
    }

    public static function isConfigured(): bool
    {
        return filled(self::clientId()) && filled(self::clientSecret());
    }

    public static function redirectUri(): string
    {
        return url(config('services.google.redirect') ?: '/auth/google/callback');
    }

    private static function resolve(string $key, mixed $fallback): ?string
    {
        $stored = Setting::get($key);

        if (filled($stored)) {
            return trim($stored);
        }

        return filled($fallback) ? trim((string) $fallback) : null;
    }
}
