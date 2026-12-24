<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Note;

/**
 * Suma de las líneas por tipo de operación.
 *
 * @internal
 */
final class Totals
{
    /**
     * @var array<string, float>
     */
    private array $bases = [];

    /**
     * @var array<string, float>
     */
    private array $taxes = [];

    private float $icbper = 0.0;

    public function add(Operation $operation, float $base, float $tax, float $icbper): void
    {
        $name = $operation->name;
        $this->bases[$name] = round(($this->bases[$name] ?? 0) + $base, 2);
        $this->taxes[$name] = round(($this->taxes[$name] ?? 0) + $tax, 2);
        $this->icbper = round($this->icbper + $icbper, 2);
    }

    public function fill(Invoice|Note $document): void
    {
        $igv = $this->tax(Operation::Gravada) ?? 0.0;
        $ivap = $this->tax(Operation::Ivap);
        $taxes = round($igv + $ivap + $this->icbper, 2);
        // Las gratuitas no se cobran.
        $value = round(array_sum($this->bases) - $this->base(Operation::Gratuita), 2);
        $total = round($value + $taxes, 2);

        $document
            ->setTotalGravadas($this->base(Operation::Gravada))
            ->setTotalExoneradas($this->base(Operation::Exonerada))
            ->setTotalInafectas($this->base(Operation::Inafecta))
            ->setTotalExportacion($this->base(Operation::Exportacion))
            ->setTotalGratuitas($this->base(Operation::Gratuita))
            ->setIgvGratuitas($this->tax(Operation::Gratuita))
            ->setBaseIvap($this->base(Operation::Ivap))
            ->setIvap($ivap)
            ->setIgv($igv)
            ->setIcbper($this->icbper ?: null)
            ->setTotalImpuestos($taxes)
            ->setTotal($total);
        $document
            ->setValorVenta($value)
            ->setPrecioVenta($total);
    }

    private function base(Operation $operation): ?float
    {
        return $this->bases[$operation->name] ?? null;
    }

    private function tax(Operation $operation): ?float
    {
        return $this->taxes[$operation->name] ?? null;
    }
}
