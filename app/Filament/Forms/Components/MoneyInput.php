<?php

namespace App\Filament\Forms\Components;

use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Input nominal Rupiah: menampilkan titik ribuan saat diketik ("10.000"),
 * tetapi tetap menyimpan angka mentah (10000) ke database.
 */
class MoneyInput extends TextInput
{
    public static function make(?string $name = null): static
    {
        return parent::make($name)
            ->prefix('Rp')
            ->type('text')
            ->inputMode('numeric')
            ->rule('numeric')
            ->formatStateUsing(static fn (mixed $state): ?string => Money::input($state))
            ->dehydrateStateUsing(static fn (mixed $state): ?int => Money::raw($state))
            ->extraInputAttributes([
                'x-on:input' => static::thousandSeparatorScript(),
            ]);
    }

    /**
     * Validasi (numeric, min, max) butuh angka mentah, sedangkan state form
     * berisi "10.000" agar titik ribuan tetap terlihat pengguna.
     */
    public function mutateStateForValidation(mixed $state): mixed
    {
        $numericState = Money::raw($state);

        return parent::mutateStateForValidation($numericState ?? $state);
    }

    /**
     * Skrip Alpine kecil untuk menyisipkan titik ribuan tanpa plugin mask
     * tambahan. Nilai terformat tetap terkirim ke server, lalu diubah lagi
     * menjadi angka bulat oleh dehydrateStateUsing().
     */
    protected static function thousandSeparatorScript(): RawJs
    {
        return RawJs::make(<<<'JS'
            (() => {
                const input = $event.target
                const raw = input.value
                const negative = raw.trimStart().startsWith('-')
                const digits = raw.replace(/\D/g, '')
                const caret = input.selectionStart ?? raw.length
                const digitsBeforeCaret = raw.slice(0, caret).replace(/\D/g, '').length

                let formatted = digits
                    .replace(/^0+(?=\d)/, '')
                    .replace(/\B(?=(\d{3})+(?!\d))/g, '.')

                if (digits.length === 0) {
                    formatted = negative ? '-' : ''
                } else if (negative) {
                    formatted = '-' + formatted
                }

                if (formatted === raw) {
                    return
                }

                input.value = formatted

                let position = 0

                if (digitsBeforeCaret > 0) {
                    let seen = 0

                    for (let index = 0; index < formatted.length; index++) {
                        if (/\d/.test(formatted[index])) {
                            seen++

                            if (seen === digitsBeforeCaret) {
                                position = index + 1

                                break
                            }
                        }
                    }
                } else if (negative) {
                    position = 1
                }

                input.setSelectionRange(position, position)
                input.dispatchEvent(new Event('input', { bubbles: true }))
            })()
            JS);
    }
}
