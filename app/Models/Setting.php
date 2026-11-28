<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * @var array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'encrypted',
        ];
    }

    /**
     * Ambil nilai pengaturan dari database dengan cache.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $cached = Cache::rememberForever(static::cacheKey($key), function () use ($key): array {
            try {
                if (! Schema::hasTable('settings')) {
                    return ['value' => null];
                }

                return ['value' => static::query()->where('key', $key)->first()?->value];
            } catch (Throwable) {
                return ['value' => null];
            }
        });

        $value = $cached['value'] ?? null;

        return filled($value) ? (string) $value : $default;
    }

    /**
     * Simpan nilai pengaturan. Nilai kosong akan menghapus baris terkait.
     */
    public static function set(string $key, ?string $value): void
    {
        $value = is_string($value) ? trim($value) : $value;

        if (blank($value)) {
            static::query()->where('key', $key)->delete();
        } else {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(static::cacheKey($key));
    }

    public static function forget(string $key): void
    {
        Cache::forget(static::cacheKey($key));
    }

    private static function cacheKey(string $key): string
    {
        return 'settings.'.$key;
    }
}
