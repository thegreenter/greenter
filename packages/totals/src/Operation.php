<?php

declare(strict_types=1);

namespace Greenter\Totals;

/**
 * Tipo de operación de una línea, según su afectación al IGV (catálogo 07).
 *
 * @internal
 */
enum Operation
{
    case Gravada;
    case Ivap;
    case Exonerada;
    case Inafecta;
    case Exportacion;
    case Gratuita;

    /**
     * @param string $code Código de afectación al IGV
     * @param bool   $free Si tiene valor gratuito: 17 (IVAP) y 40 (exportación) también pueden ser gratuitas
     *
     * @throws TotalsException Si el código no existe
     */
    public static function fromCode(string $code, bool $free): self
    {
        return match ($code) {
            '10' => self::Gravada,
            '17' => $free ? self::Gratuita : self::Ivap,
            '20' => self::Exonerada,
            '30' => self::Inafecta,
            '40' => $free ? self::Gratuita : self::Exportacion,
            '11', '12', '13', '14', '15', '16', '21', '31', '32', '33', '34', '35', '36', '37' => self::Gratuita,
            default => throw new TotalsException("la afectación al IGV '$code' no existe en el catálogo 07."),
        };
    }

    /**
     * Tasa por defecto del código, 0 si no paga IGV ni IVAP.
     */
    public static function defaultRate(string $code): float
    {
        return match (true) {
            $code === '17' => 4.0,
            self::paysIgv($code) => 18.0,
            default => 0.0,
        };
    }

    /**
     * Gravadas, incluidas las gratuitas.
     */
    public static function paysIgv(string $code): bool
    {
        return in_array($code, ['10', '11', '12', '13', '14', '15', '16'], true);
    }
}
