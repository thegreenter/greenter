<?php

namespace Greenter\Xml\Filter;

/**
 * Class FormatFilter.
 * @internal
 */
class FormatFilter
{
    public static function number($number, $decimals = 2): ?string
    {
        return number_format($number, $decimals, '.', '');
    }

    public static function numberLimit($number, $decimals): ?string
    {
        $numString = (string)$number;
        $applyFormat = self::getDecimalsLength($numString) > $decimals || strpos($numString, "E") !== false;

        return $applyFormat ? self::number($number, $decimals) : $number;
    }

    private static function getDecimalsLength(string $number): int
    {
        $lasPosition = strrchr($number, '.');
        if ($lasPosition === false) {
            return 0;
        }

        return strlen(substr($lasPosition, 1));
    }
}
