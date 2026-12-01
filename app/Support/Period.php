<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Helper periode bulanan, dipakai filter dashboard dengan format state "2026-11".
 */
final class Period
{
    /**
     * Ubah nilai filter "Y-m" menjadi awal bulan. Nilai kosong atau tidak valid
     * dianggap sebagai bulan berjalan.
     */
    public static function month(mixed $value = null): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $value);

            if ($month !== false) {
                return $month->startOfMonth();
            }
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    /**
     * Nilai state untuk sebuah bulan, contoh: "2026-11".
     */
    public static function value(CarbonInterface $month): string
    {
        return CarbonImmutable::instance($month)->format('Y-m');
    }

    /**
     * Label bulan dalam bahasa Indonesia, contoh: "November 2026".
     */
    public static function label(CarbonInterface $month): string
    {
        return CarbonImmutable::instance($month)->locale('id')->translatedFormat('F Y');
    }
}
