<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Invoice;

/**
 * Descuenta los anticipos de una factura o boleta.
 *
 * SUNAT exige un descuento global según el tipo de operación (3287). Se genera a partir de los anticipos, salvo que
 * haya varios tipos: ahí el documento indica cuánto corresponde a cada uno.
 *
 * @internal
 */
final class Prepayments
{
    /**
     * Descuentos por anticipos (catálogo 53): gravados, exonerados e inafectos.
     */
    public const CODES = ['04', '05', '06'];

    /**
     * @throws TotalsException
     */
    public static function apply(Invoice $invoice, Totals $sums): void
    {
        $total = self::total($invoice);
        if ($total === 0.0) {
            return;
        }

        $others = [];
        $amounts = [];
        foreach ($invoice->getDescuentos() ?? [] as $charge) {
            $code = (string)$charge->getCodigo();
            if (!in_array($code, self::CODES, true)) {
                $others[] = $charge;
                continue;
            }
            $amounts[$code] = round((float)$charge->getMonto(), 2);
            if ($amounts[$code] <= 0) {
                throw new TotalsException("El descuento $code debe tener un monto mayor a cero: la parte de los anticipos, con IGV.");
            }
        }

        $discounts = [];
        foreach ($amounts ?: [self::codeOf($sums) => $total] as $code => $amount) {
            $base = $sums->prepay(self::operationOf($code, $sums), $amount);
            $discounts[] = (new Charge())->setCodigo($code)->setBase($base)->setMonto($base);
        }
        if ($amounts !== [] && round(array_sum($amounts), 2) !== $total) {
            throw new TotalsException("Los descuentos 04, 05 y 06 deben sumar el total de los anticipos ($total).");
        }
        if ($sums->payable() < 0) {
            throw new TotalsException('Los anticipos y descuentos superan el importe total.');
        }

        $invoice->setDescuentos([...$others, ...$discounts])->setTotalAnticipos($total);
    }

    private static function total(Invoice $invoice): float
    {
        $total = 0.0;
        foreach (array_values($invoice->getAnticipos() ?? []) as $index => $prepayment) {
            $amount = round((float)$prepayment->getTotal(), 2);
            if ($amount <= 0) {
                throw new TotalsException('Anticipo '.($index + 1).': el total debe ser mayor a cero, con IGV.');
            }
            $total = round($total + $amount, 2);
        }

        return $total;
    }

    private static function codeOf(Totals $sums): string
    {
        $operations = $sums->operations();
        if (count($operations) !== 1) {
            throw new TotalsException(
                'Hay varios tipos de operación: repartir los anticipos en descuentos 04 (gravadas), 05 (exoneradas) y 06 (inafectas).'
            );
        }

        return match ($operations[0]) {
            Operation::Gravada, Operation::Ivap => '04',
            Operation::Exonerada => '05',
            default => '06',
        };
    }

    private static function operationOf(string $code, Totals $sums): Operation
    {
        $operations = match ($code) {
            '04' => [Operation::Gravada, Operation::Ivap],
            '05' => [Operation::Exonerada],
            default => [Operation::Inafecta, Operation::Exportacion],
        };
        foreach ($sums->operations() as $operation) {
            if (in_array($operation, $operations, true)) {
                return $operation;
            }
        }

        throw new TotalsException("El descuento $code no corresponde a ninguna línea.");
    }
}
