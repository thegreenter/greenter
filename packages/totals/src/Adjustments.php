<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Charge;

/**
 * Descuentos o cargos de una línea o del documento (catálogo 53).
 *
 * Cada uno indica solo `factor` o `monto`. No modifica los recibidos.
 *
 * @internal
 */
final class Adjustments
{
    private const FACTOR_DECIMALS = 5;

    /**
     * @var array<string, Charge>
     */
    private array $charges = [];

    /**
     * @param string        $name    `descuento` o `cargo`
     * @param Charge[]|null $charges
     * @param string[]      $codes   Códigos permitidos
     *
     * @throws TotalsException
     */
    public function __construct(private readonly string $name, ?array $charges, array $codes)
    {
        foreach ($charges ?? [] as $charge) {
            $code = (string)$charge->getCodigo();
            if (!in_array($code, $codes, true)) {
                throw new TotalsException("el $name '$code' no se calcula aquí, usar ".implode(' o ', $codes).'.');
            }
            if (isset($this->charges[$code])) {
                throw new TotalsException("el $name $code está repetido, juntarlos en uno.");
            }
            if (!empty($charge->getBase()) || empty($charge->getFactor()) === empty($charge->getMonto())) {
                throw new TotalsException("en el $name $code indicar solo factor o monto.");
            }
            $this->charges[$code] = clone $charge;
        }
    }

    public function has(string $code): bool
    {
        return isset($this->charges[$code]);
    }

    public function isEmpty(): bool
    {
        return $this->charges === [];
    }

    /**
     * Importe según el factor o el monto, 0 si no tiene ese código.
     *
     * @throws TotalsException Si es negativo, el factor pasa de 1, o el descuento no deja nada por cobrar
     */
    public function amount(string $code, float $base): float
    {
        if (!$this->has($code)) {
            return 0.0;
        }

        $charge = $this->charges[$code];
        $factor = $charge->getFactor();
        if (!empty($factor)) {
            if ($factor < 0 || $factor > 1) {
                throw new TotalsException("el factor del {$this->name} $code debe estar entre 0 y 1 (ejm: 0.10 es 10 %).");
            }
            // El XML lleva 5 decimales, y SUNAT compara el monto con la base por el factor (3290).
            $factor = round($factor, self::FACTOR_DECIMALS);
            $charge->setFactor($factor);
        }
        $amount = round(empty($factor) ? (float)$charge->getMonto() : $base * $factor, 2);
        if ($amount < 0) {
            throw new TotalsException("el {$this->name} $code debe ser positivo.");
        }
        if ($this->name === 'descuento' && $amount >= $base) {
            throw new TotalsException("el descuento $code debe ser menor al importe ($base).");
        }

        return $amount;
    }

    /**
     * Completa el descuento o cargo, si lo tiene.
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
