<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Invoice;

/**
 * Descuentos y cargos globales de una factura o boleta.
 *
 * @internal
 */
final class GlobalAdjustments
{
    /**
     * Cambian el IGV.
     */
    private const DISCOUNT = '02';
    private const CHARGE = '49';

    /**
     * No cambian el IGV.
     */
    private const DISCOUNT_AFTER_TAX = '03';
    private const CHARGE_AFTER_TAX = '50';
    private const FISE = '45';

    /**
     * Recargo al consumo o propinas: el factor se aplica al valor de venta, sin IGV.
     */
    private const TIP = '46';

    /**
     * Completa los del documento, y los aplica a la suma de las líneas.
     *
     * @throws TotalsException
     */
    public static function apply(Invoice $invoice, Totals $sums): void
    {
        $codes = [self::DISCOUNT, self::DISCOUNT_AFTER_TAX];
        if (!empty($invoice->getAnticipos())) {
            $codes = [...$codes, ...Prepayments::CODES];
        }
        $discounts = new Adjustments('descuento', $invoice->getDescuentos(), $codes);
        $charges = new Adjustments(
            'cargo',
            $invoice->getCargos(),
            [self::FISE, self::TIP, self::CHARGE, self::CHARGE_AFTER_TAX]
        );

        if ($discounts->has(self::DISCOUNT) || $charges->has(self::CHARGE)) {
            $base = $sums->taxableBase();
            if ($base === 0.0) {
                throw new TotalsException(
                    'El descuento 02 y el cargo 49 requieren líneas gravadas o de IVAP, usar 03 o 50.'
                );
            }
            $discount = self::fill($discounts, self::DISCOUNT, $base);
            $sums->adjustBase(round(self::fill($charges, self::CHARGE, $base) - $discount, 2));
        }

        // Todos sobre el mismo importe: el orden no cambia el resultado.
        $payable = $sums->payable();
        $sums->chargePayable(self::fill($charges, self::TIP, $sums->value()));
        $sums->chargePayable(self::fill($charges, self::FISE, $payable));
        $sums->chargePayable(self::fill($charges, self::CHARGE_AFTER_TAX, $payable));
        $sums->discountPayable(self::fill($discounts, self::DISCOUNT_AFTER_TAX, $payable));

        $invoice->setDescuentos($discounts->all())->setCargos($charges->all());
    }

    private static function fill(Adjustments $adjustments, string $code, float $base): float
    {
        $amount = $adjustments->amount($code, $base);
        $adjustments->fill($code, $base, $amount);

        return $amount;
    }
}
