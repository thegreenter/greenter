<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Charge;

/**
 * Descuentos de una línea o del documento (catálogo 53).
 *
 * Cada uno indica solo `factor` o `monto`. No modifica los recibidos.
 *
 * @internal
 */
final class Discounts
{
    /**
     * De línea, baja el IGV.
     */
    public const LINE = '00';

    /**
     * De línea, no baja el IGV.
     */
    public const LINE_AFTER_TAX = '01';

    /**
     * Global, baja el IGV.
     */
    public const GLOBAL = '02';

    /**
     * Global, no baja el IGV.
     */
    public const GLOBAL_AFTER_TAX = '03';

    private const FACTOR_DECIMALS = 5;

    /**
     * @var array<string, Charge>
     */
    private array $charges = [];

    /**
     * @param Charge[] $charges
     * @param string[] $codes   Códigos permitidos
     *
     * @throws TotalsException
     */
    public function __construct(array $charges, array $codes)
    {
        foreach ($charges as $charge) {
            $code = (string)$charge->getCodigo();
            if (!in_array($code, $codes, true)) {
                throw new TotalsException("el descuento '$code' no se calcula aquí, usar ".implode(' o ', $codes).'.');
            }
            if (isset($this->charges[$code])) {
                throw new TotalsException("el descuento $code está repetido, juntarlos en uno.");
            }
            if (!empty($charge->getBase()) || empty($charge->getFactor()) === empty($charge->getMonto())) {
                throw new TotalsException("en el descuento $code indicar solo factor o monto.");
            }
            $this->charges[$code] = clone $charge;
        }
    }

    public function has(string $code): bool
    {
        return isset($this->charges[$code]);
    }

    /**
     * Importe a descontar, 0 si no tiene ese descuento.
     *
     * @throws TotalsException Si es negativo, o no deja nada por cobrar
     */
    public function amount(string $code, float $base): float
    {
        if (!$this->has($code)) {
            return 0.0;
        }

        $charge = $this->charges[$code];
        $factor = $charge->getFactor();
        if (!empty($factor)) {
            // El XML lleva 5 decimales, y SUNAT compara el monto con la base por el factor (3290).
            $factor = round($factor, self::FACTOR_DECIMALS);
            $charge->setFactor($factor);
        }
        $amount = round(empty($factor) ? (float)$charge->getMonto() : $base * $factor, 2);
        if ($amount < 0 || $amount >= $base) {
            throw new TotalsException("el descuento $code debe ser positivo y menor al importe ($base).");
        }

        return $amount;
    }

    /**
     * Completa el descuento, si lo tiene.
     */
    public function fill(string $code, float $base, float $amount): void
    {
        if ($this->has($code)) {
            $this->charges[$code]->setBase($base)->setMonto($amount);
        }
    }

    /**
     * @return Charge[]|null
     */
    public function all(): ?array
    {
        return array_values($this->charges) ?: null;
    }
}
