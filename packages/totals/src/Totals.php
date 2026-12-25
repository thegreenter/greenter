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
    private float $baseIsc = 0.0;
    private float $isc = 0.0;
    private float $baseOthers = 0.0;
    private float $others = 0.0;
    private float $rounding = 0.0;

    /**
     * Descuentos que no bajan el IGV.
     */
    private float $discounts = 0.0;

    /**
     * Cargos que no suben el IGV.
     */
    private float $charges = 0.0;

    /**
     * Parte de las bases e impuestos que ya se pagó con anticipos.
     *
     * @var array<string, float>
     */
    private array $prepaidBases = [];

    /**
     * @var array<string, float>
     */
    private array $prepaidTaxes = [];

    public function add(Operation $operation, float $rate, float $base, float $tax, float $icbper): void
    {
        $name = $operation->name;
        $this->rates[$name] = $rate;
        $this->bases[$name] = round(($this->bases[$name] ?? 0) + $base, 2);
        $this->taxes[$name] = round(($this->taxes[$name] ?? 0) + $tax, 2);
        $this->icbper = round($this->icbper + $icbper, 2);
    }

    public function addIsc(float $base, float $amount): void
    {
        $this->baseIsc = round($this->baseIsc + $base, 2);
        $this->isc = round($this->isc + $amount, 2);
    }

    public function addOthers(float $base, float $amount): void
    {
        $this->baseOthers = round($this->baseOthers + $base, 2);
        $this->others = round($this->others + $amount, 2);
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
     * Redondea el importe por pagar.
     */
    public function round(float $amount): void
    {
        $this->rounding = $amount;
    }

    /**
     * Tipos de operación de las líneas que se cobran.
     *
     * @return list<Operation>
     */
    public function operations(): array
    {
        return array_values(array_filter(
            Operation::cases(),
            fn (Operation $operation): bool => $operation !== Operation::Gratuita && isset($this->bases[$operation->name])
        ));
    }

    /**
     * Descuenta un anticipo.
     *
     * @param float $amount Con impuesto
     *
     * @return float Su base
     *
     * @throws TotalsException Si supera las operaciones de ese tipo
     */
    public function prepay(Operation $operation, float $amount): float
    {
        $name = $operation->name;
        $available = round($this->bases[$name] + $this->taxes[$name], 2);
        if ($amount > $available) {
            throw new TotalsException("Los anticipos ($amount) superan las operaciones de tipo $name ($available).");
        }

        // El redondeo no puede dejar una base ni un impuesto negativos.
        $base = round($amount / (1 + $this->rates[$name] / 100), 2);
        $base = min(max($base, round($amount - $this->taxes[$name], 2)), $this->bases[$name]);
        $this->prepaidBases[$name] = $base;
        $this->prepaidTaxes[$name] = round($amount - $base, 2);

        return $base;
    }

    /**
     * Importe por pagar.
     */
    public function payable(): float
    {
        return round($this->value() + $this->taxes() + $this->charges - $this->discounts - $this->prepaid() + $this->rounding, 2);
    }

    public function fill(Invoice|Note $document): void
    {
        $document
            ->setTotalGravadas($this->unpaidBase(Operation::Gravada))
            ->setTotalExoneradas($this->unpaidBase(Operation::Exonerada))
            ->setTotalInafectas($this->unpaidBase(Operation::Inafecta))
            ->setTotalExportacion($this->base(Operation::Exportacion)) // SUNAT la exige completa (3273)
            ->setTotalGratuitas($this->base(Operation::Gratuita))
            ->setIgvGratuitas($this->tax(Operation::Gratuita))
            ->setBaseIvap($this->unpaidBase(Operation::Ivap))
            ->setIvap($this->unpaidTax(Operation::Ivap))
            ->setIgv($this->unpaidTax(Operation::Gravada) ?? 0.0)
            ->setBaseIsc($this->baseIsc ?: null)
            ->setIsc($this->isc ?: null)
            ->setBaseOtros($this->baseOthers ?: null)
            ->setOtrosTributos($this->others ?: null)
            ->setRedondeo($this->rounding ?: null)
            ->setIcbper($this->icbper ?: null)
            ->setTotalImpuestos(round($this->taxes() - array_sum($this->prepaidTaxes), 2))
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
        return round($this->tax(Operation::Gravada) + $this->tax(Operation::Ivap) + $this->isc + $this->others + $this->icbper, 2);
    }

    private function taxable(): Operation
    {
        return isset($this->bases[Operation::Gravada->name]) ? Operation::Gravada : Operation::Ivap;
    }

    private function prepaid(): float
    {
        return round(array_sum($this->prepaidBases) + array_sum($this->prepaidTaxes), 2);
    }

    private function unpaidBase(Operation $operation): ?float
    {
        $base = $this->base($operation);

        return $base === null ? null : round($base - ($this->prepaidBases[$operation->name] ?? 0), 2);
    }

    private function unpaidTax(Operation $operation): ?float
    {
        $tax = $this->tax($operation);

        return $tax === null ? null : round($tax - ($this->prepaidTaxes[$operation->name] ?? 0), 2);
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
