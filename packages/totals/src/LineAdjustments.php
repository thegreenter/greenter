<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\SaleDetail;

/**
 * Descuentos y cargos de una línea.
 *
 * El precio unitario queda con ellos (3270), y el valor unitario sin ellos (3271).
 *
 * @internal
 */
final class LineAdjustments
{
    private const PRICE_DECIMALS = 10;

    /**
     * Cambian el IGV.
     */
    private const DISCOUNT = '00';
    private const CHARGE = '47';

    /**
     * No cambian el IGV.
     */
    private const DISCOUNT_AFTER_TAX = '01';
    private const CHARGE_AFTER_TAX = '48';

    private readonly Adjustments $discounts;
    private readonly Adjustments $charges;

    private float $charge = 0.0;

    /**
     * @throws TotalsException
     */
    public function __construct(private readonly SaleDetail $line, Operation $operation, private readonly bool $isNote)
    {
        $this->discounts = new Adjustments('descuento', $line->getDescuentos(), [self::DISCOUNT, self::DISCOUNT_AFTER_TAX]);
        $this->charges = new Adjustments('cargo', $line->getCargos(), [self::CHARGE, self::CHARGE_AFTER_TAX]);

        if (!$this->isEmpty() && $operation === Operation::Gratuita) {
            throw new TotalsException('una operación gratuita no lleva descuentos ni cargos.');
        }
        if ($isNote && $this->discounts->has(self::DISCOUNT_AFTER_TAX)) {
            throw new TotalsException('SUNAT no admite el descuento 01 en las notas, usar 00.');
        }
        if ($isNote && $this->charges->has(self::CHARGE_AFTER_TAX)) {
            throw new TotalsException('SUNAT no admite el cargo 48 en las notas, usar 47 u otrosCargos en la nota.');
        }
    }

    /**
     * Aplica al importe de la línea los que cambian el IGV.
     */
    public function adjust(float $amount): float
    {
        $this->charge = $this->charges->amount(self::CHARGE, $amount);

        return round($amount + $this->charge - $this->discounts->amount(self::DISCOUNT, $amount), 2);
    }

    /**
     * Completa la línea, y suma los que no cambian el IGV.
     *
     * @param float $tax    IGV, ISC y otros tributos
     * @param float $factor Lo que incluye el importe de la línea: 1.18 si solo tiene IGV, 1 si no tiene impuestos
     */
    public function apply(float $base, float $tax, float $factor, Totals $sums): void
    {
        if ($this->isEmpty()) {
            return;
        }

        $quantity = (float)$this->line->getCantidad();
        $total = round($base + $tax, 2);
        $discount = $this->discounts->amount(self::DISCOUNT_AFTER_TAX, $total);
        $charge = $this->charges->amount(self::CHARGE_AFTER_TAX, $total);
        $this->line->setPrecioUnitario(round(($total + $charge - $discount) / $quantity, self::PRICE_DECIMALS));

        if ($this->isNote) {
            // SUNAT no los lee en las notas: el valor unitario ya debe tenerlos.
            $this->line
                ->setValorUnitario(round($base / $quantity, self::PRICE_DECIMALS))
                ->setDescuentos(null)
                ->setCargos(null);

            return;
        }

        $this->fillTaxed($base, round((float)$this->line->getValorUnitario() * $quantity, 2), $factor);
        $this->discounts->fill(self::DISCOUNT_AFTER_TAX, $total, $discount);
        $this->charges->fill(self::CHARGE_AFTER_TAX, $total, $charge);
        $this->line->setDescuentos($this->discounts->all())->setCargos($this->charges->all());

        $sums->discountPayable($discount);
        $sums->chargePayable($charge);
    }

    /**
     * Sin IGV, y a partir de la base ya redondeada: el valor de venta debe coincidir con ellos (3271).
     */
    private function fillTaxed(float $base, float $gross, float $factor): void
    {
        $charge = $this->discounts->has(self::DISCOUNT) ? round($this->charge / $factor, 2) : round($base - $gross, 2);

        $this->charges->fill(self::CHARGE, $gross, max($charge, 0.0));
        $this->discounts->fill(self::DISCOUNT, $gross, max(round($gross + round($this->charge / $factor, 2) - $base, 2), 0.0));
    }

    private function isEmpty(): bool
    {
        return $this->discounts->isEmpty() && $this->charges->isEmpty();
    }
}
