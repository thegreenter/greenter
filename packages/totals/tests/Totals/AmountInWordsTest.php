<?php

declare(strict_types=1);

namespace Tests\Greenter\Totals;

use Greenter\Totals\AmountInWords;
use Greenter\Totals\TotalsException;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    /**
     * @dataProvider amountProvider
     */
    public function testFormat(float $amount, string $words): void
    {
        $this->assertSame("SON $words SOLES", AmountInWords::format($amount, 'PEN'));
    }

    public function amountProvider(): array
    {
        return [
            [0, 'CERO CON 00/100'],
            [0.05, 'CERO CON 05/100'],
            [1, 'UNO CON 00/100'],
            [16.99, 'DIECISÉIS CON 99/100'],
            [21, 'VEINTIUNO CON 00/100'],
            [40, 'CUARENTA CON 00/100'],
            [100, 'CIEN CON 00/100'],
            [101.5, 'CIENTO UNO CON 50/100'],
            [999.999, 'MIL CON 00/100'],
            [1001, 'MIL UNO CON 00/100'],
            [21000, 'VEINTIÚN MIL CON 00/100'],
            [31531.1, 'TREINTA Y UN MIL QUINIENTOS TREINTA Y UNO CON 10/100'],
            [100000, 'CIEN MIL CON 00/100'],
            [1000000, 'UN MILLÓN CON 00/100'],
            [21000001, 'VEINTIÚN MILLONES UNO CON 00/100'],
            [1001001000, 'MIL UN MILLONES MIL CON 00/100'],
            [999999999999.99, 'NOVECIENTOS NOVENTA Y NUEVE MIL NOVECIENTOS NOVENTA Y NUEVE MILLONES '
                .'NOVECIENTOS NOVENTA Y NUEVE MIL NOVECIENTOS NOVENTA Y NUEVE CON 99/100'],
        ];
    }

    public function testCurrency(): void
    {
        $this->assertSame('SON DOS CON 00/100 DÓLARES AMERICANOS', AmountInWords::format(2, 'USD'));
        $this->assertSame('SON DOS CON 00/100 EUROS', AmountInWords::format(2, 'EUR'));
        $this->assertSame('SON DOS CON 00/100 CLP', AmountInWords::format(2, 'CLP'));
    }

    /**
     * @dataProvider errorProvider
     */
    public function testErrors(float $amount, string $currency): void
    {
        $this->expectException(TotalsException::class);
        AmountInWords::format($amount, $currency);
    }

    public function errorProvider(): array
    {
        return [[1, ''], [-1, 'PEN'], [999999999999.999, 'PEN'], [1e12, 'PEN']];
    }
}
