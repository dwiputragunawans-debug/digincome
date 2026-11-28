<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('inputAmounts')]
    public function test_input_formats_amounts_with_thousand_separators(mixed $amount, ?string $expected): void
    {
        $this->assertSame($expected, Money::input($amount));
    }

    /**
     * @return array<string, array{mixed, ?string}>
     */
    public static function inputAmounts(): array
    {
        return [
            'angka bulat' => [10000, '10.000'],
            'angka besar' => [48_250_000, '48.250.000'],
            'desimal dari database' => ['1500000.00', '1.500.000'],
            'sudah bertitik' => ['1.500.000', '1.500.000'],
            'nol' => [0, '0'],
            'negatif' => [-500_000, '-500.000'],
            'kosong' => [null, null],
            'string kosong' => ['', null],
            'bukan angka' => ['abc', null],
        ];
    }
}
