<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Note;

/**
 * Suma de las líneas por tipo de operación, con los descuentos y cargos globales.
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

    /**
     * @var array<string, float>
     */
    private array $rates = [];

    private float $icbper = 0.0;

    /**
     * Descuentos que no bajan el IGV.
     */
    private float $discounts = 0.0;

    /**
     * Cargos que no suben el IGV.
     */
    private float $charges = 0.0;

    public function add(Operation $operation, float $rate, float $base, float $tax, float $icbper): void
    {
        $name = $operation->name;
        $this->rates[$name] = $rate;
        $this->bases[$name] = round(($this->bases[$name] ?? 0) + $base, 2);
        $this->taxes[$name] = round(($this->taxes[$name] ?? 0) + $tax, 2);
        $this->icbper = round($this->icbper + $icbper, 2);
    }

    /**
     * Base que paga IGV o IVAP, 0 si no hay. SUNAT no permite mezclarlos (2644).
     */
    public function taxableBase(): float
    {
        return $this->base($this->taxable()) ?? 0.0;
    }

    /**
     * Cambia la base y su impuesto.
     *
     * @param float $amount Negativo para bajarla
     */
    public function adjustBase(float $amount): void
    {
        $name = $this->taxable()->name;
        $this->bases[$name] = round($this->bases[$name] + $amount, 2);
        $this->taxes[$name] = round($this->taxes[$name] + round($amount * $this->rates[$name] / 100, 2), 2);
    }

    /**
     * Baja solo el importe por pagar.
     */
    public function discountPayable(float $amount): void
    {
        $this->discounts = round($this->discounts + $amount, 2);
    }

    /**
     * Sube solo el importe por pagar.
     */
    public function chargePayable(float $amount): void
    {
        $this->charges = round($this->charges + $amount, 2);
    }

    /**
     * Importe por pagar.
     */
    public function payable(): float
    {
        return round($this->value() + $this->taxes() + $this->charges - $this->discounts, 2);
    }

    public function fill(Invoice|Note $document): void
    {
        $document
            ->setTotalGravadas($this->base(Operation::Gravada))
            ->setTotalExoneradas($this->base(Operation::Exonerada))
            ->setTotalInafectas($this->base(Operation::Inafecta))
            ->setTotalExportacion($this->base(Operation::Exportacion))
            ->setTotalGratuitas($this->base(Operation::Gratuita))
            ->setIgvGratuitas($this->tax(Operation::Gratuita))
            ->setBaseIvap($this->base(Operation::Ivap))
            ->setIvap($this->tax(Operation::Ivap))
            ->setIgv($this->tax(Operation::Gravada) ?? 0.0)
            ->setIcbper($this->icbper ?: null)
            ->setTotalImpuestos($this->taxes())
            ->setOtrosCargos($this->charges ?: null)
            ->setTotal($this->payable());
        $document
            ->setValorVenta($this->value())
            ->setPrecioVenta(round($this->value() + $this->taxes(), 2));
        if ($document instanceof Invoice) {
            $document->setOtrosDescuentos($this->discounts ?: null);
        }
    }

    /**
     * Valor de venta. Las gratuitas no se cobran.
     */
    public function value(): float
    {
        return round(array_sum($this->bases) - $this->base(Operation::Gratuita), 2);
    }

    private function taxes(): float
    {
        return round($this->tax(Operation::Gravada) + $this->tax(Operation::Ivap) + $this->icbper, 2);
    }

    private function taxable(): Operation
    {
        return isset($this->bases[Operation::Gravada->name]) ? Operation::Gravada : Operation::Ivap;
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
