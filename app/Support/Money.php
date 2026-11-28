<?php

namespace App\Support;

final class Money
{
    /**
     * Format angka menjadi Rupiah, contoh: Rp14.500.000.
     */
    public static function idr(float|int|string|null $amount, bool $withPlusSign = false): string
    {
        $amount = (float) $amount;

        if ($amount < 0) {
            return '-Rp'.number_format(abs($amount), 0, ',', '.');
        }

        return ($withPlusSign && $amount > 0 ? '+' : '').'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * Format angka untuk nilai input teks, contoh: 10000 menjadi "10.000".
     */
    public static function input(float|int|string|null $amount): ?string
    {
        $amount = self::raw($amount);

        return $amount === null ? null : number_format($amount, 0, ',', '.');
    }

    /**
     * Ubah nilai input (mentah maupun bertitik) menjadi angka bulat.
     */
    public static function raw(float|int|string|null $amount): ?int
    {
        if ($amount === null) {
            return null;
        }

        if (is_string($amount)) {
            $amount = trim($amount);

            if ($amount === '') {
                return null;
            }

            if (preg_match('/^(-?)(\d{1,3}(?:\.\d{3})+)$/', $amount, $matches) === 1) {
                $amount = $matches[1].str_replace('.', '', $matches[2]);
            }
        }

        if (! is_numeric($amount)) {
            return null;
        }

        return (int) round((float) $amount);
    }

    /**
     * Format ringkas untuk label grafik, contoh: 14,5 jt.
     */
    public static function compact(float|int|string|null $amount): string
    {
        $amount = (float) $amount;
        $absolute = abs($amount);

        $result = match (true) {
            $absolute >= 1_000_000_000 => number_format($amount / 1_000_000_000, 1, ',', '.').' M',
            $absolute >= 1_000_000 => number_format($amount / 1_000_000, 1, ',', '.').' jt',
            $absolute >= 1_000 => number_format($amount / 1_000, 0, ',', '.').' rb',
            default => number_format($amount, 0, ',', '.'),
        };

        return 'Rp'.$result;
    }
}
