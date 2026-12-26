<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\SaleDetail;

/**
 * Otros tributos de una línea: un porcentaje del valor de venta, o un importe. No pagan IGV.
 *
 * @internal
 */
final class OtherTaxes
{
    private const RATE_DECIMALS = 5;

    /**
     * @param float $rate  Sobre el valor de venta, ejm: 0.02
     * @param float $fixed Importe que no depende del valor de venta
     */
    private function __construct(private readonly float $rate, private readonly float $fixed)
    {
    }

    /**
     * @throws TotalsException
     */
    public static function fromLine(SaleDetail $line, Operation $operation): self
    {
        $given = array_filter([
            'porcentajeOtros' => $line->getPorcentajeOtros(),
            'baseOtros' => $line->getBaseOtros(),
            'otrosTributos' => $line->getOtrosTributos(),
        ]);
        if ($given === []) {
            return new self(0, 0);
        }
        if (count($given) > 1 || isset($given['baseOtros']) || min($given) < 0) {
            throw new TotalsException('indicar solo porcentajeOtros u otrosTributos, mayor a cero.');
        }
        if (in_array($operation, [Operation::Exportacion, Operation::Gratuita], true)) {
            throw new TotalsException('los otros tributos no se calculan en operaciones de exportación ni gratuitas.');
        }

        return new self(
            round((float)$line->getPorcentajeOtros(), self::RATE_DECIMALS) / 100,
            round((float)$line->getOtrosTributos(), 2)
        );
    }

    public function rate(): float
    {
        return $this->rate;
    }

    public function fixed(): float
    {
        return $this->fixed;
    }

    public function fromValue(float $value): float
    {
        return round($value * $this->rate + $this->fixed, 2);
    }

    /**
     * Completa la línea, si los tiene. SUNAT compara el importe con la base por la tasa (3109).
     */
    public function fill(SaleDetail $line, float $value, float $amount): void
    {
        if ($this->rate + $this->fixed > 0) {
            $rate = $this->fixed > 0 ? $amount / $value : $this->rate;
            $line->setBaseOtros($value)->setPorcentajeOtros(round($rate * 100, self::RATE_DECIMALS))->setOtrosTributos($amount);
        }
    }
}
