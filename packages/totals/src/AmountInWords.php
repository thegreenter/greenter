<?php

declare(strict_types=1);

namespace Greenter\Totals;

/**
 * Escribe un importe en letras, ejm: `SON CIENTO DIECIOCHO CON 00/100 SOLES`.
 */
final class AmountInWords
{
    private const CURRENCIES = [
        'PEN' => 'SOLES',
        'USD' => 'DÓLARES AMERICANOS',
        'EUR' => 'EUROS',
    ];

    private const UNITS = [
        '', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE',
        'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIUNO', 'VEINTIDÓS',
        'VEINTITRÉS', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISÉIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE',
    ];

    private const TENS = [
        3 => 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA',
    ];

    private const HUNDREDS = [
        '', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS',
        'OCHOCIENTOS', 'NOVECIENTOS',
    ];

    private const LIMIT = 1_000_000_000_000;

    /**
     * @param float  $amount   Se redondea a 2 decimales
     * @param string $currency Código ISO 4217. Si no es PEN, USD o EUR, se escribe el código
     *
     * @throws TotalsException Si falta la moneda, o el importe es negativo o de un billón o más
     */
    public static function format(float $amount, string $currency): string
    {
        if ($currency === '') {
            throw new TotalsException('Falta la moneda para escribir el importe en letras.');
        }
        if ($amount < 0 || round($amount, 2) >= self::LIMIT) {
            throw new TotalsException('El importe en letras debe ser positivo y menor a un billón.');
        }

        $cents = max(0, (int)round($amount * 100));
        $words = self::number(intdiv($cents, 100));

        return sprintf('SON %s CON %02d/100 %s', $words, $cents % 100, self::CURRENCIES[$currency] ?? $currency);
    }

    /**
     * @param int<0, 999999999999> $number
     */
    private static function number(int $number): string
    {
        if ($number === 0) {
            return 'CERO';
        }

        $millions = intdiv($number, 1_000_000);
        $millionWords = match ($millions) {
            0 => '',
            1 => 'UN MILLÓN',
            default => self::beforeNoun(self::thousands($millions)).' MILLONES',
        };

        return trim($millionWords.' '.self::thousands($number % 1_000_000));
    }

    /**
     * @param int<0, 999999> $number
     */
    private static function thousands(int $number): string
    {
        $thousands = intdiv($number, 1000);
        $words = match ($thousands) {
            0 => '',
            1 => 'MIL',
            default => self::beforeNoun(self::hundreds($thousands)).' MIL',
        };

        return trim($words.' '.self::hundreds($number % 1000));
    }

    /**
     * @param int<0, 999> $number
     */
    private static function hundreds(int $number): string
    {
        if ($number === 100) {
            return 'CIEN';
        }

        $rest = $number % 100;
        $units = $rest % 10;
        $tens = $rest < 30
            ? self::UNITS[$rest]
            : self::TENS[intdiv($rest, 10)].($units > 0 ? ' Y '.self::UNITS[$units] : '');

        return trim(self::HUNDREDS[intdiv($number, 100)].' '.$tens);
    }

    /**
     * Antes de MIL y MILLONES: VEINTIUNO => VEINTIÚN, TREINTA Y UNO => TREINTA Y UN.
     */
    private static function beforeNoun(string $words): string
    {
        return (string)preg_replace(['/VEINTIUNO$/', '/UNO$/'], ['VEINTIÚN', 'UN'], $words);
    }
}
