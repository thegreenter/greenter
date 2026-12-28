<?php

namespace Greenter\Xml\Filter;

use DateTimeInterface;
use Greenter\Exception\MissingDateException;
use Twig\Environment;
use Twig\Extension\CoreExtension;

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

    /**
     * Reemplaza el filtro `date` de Twig, que usa la fecha actual si el valor es null.
     *
     * @param DateTimeInterface|string|null $date
     * @param \DateTimeZone|string|false|null $timezone null usa la de Twig, false conserva la de la fecha
     *
     * @throws MissingDateException Si no se informó la fecha
     */
    public static function date(Environment $twig, $date, ?string $format = null, $timezone = null): string
    {
        if ($date === null || $date === '') {
            throw new MissingDateException('Falta una fecha obligatoria');
        }

        return $twig->getExtension(CoreExtension::class)->formatDate($date, $format, $timezone);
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
