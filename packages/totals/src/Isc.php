<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\SaleDetail;

/**
 * Impuesto Selectivo al Consumo de una línea, según su sistema (catálogo 08).
 *
 * El IGV se calcula sobre el valor de venta más el ISC.
 *
 * @internal
 */
final class Isc
{
    private const BY_VALUE = '01';
    private const FIXED = '02';
    private const BY_RETAIL_PRICE = '03';

    /**
     * Lo que indica el desarrollador en cada sistema.
     */
    private const INPUTS = [
        self::BY_VALUE => ['porcentajeIsc'],
        self::FIXED => ['isc'],
        self::BY_RETAIL_PRICE => ['porcentajeIsc', 'baseIsc'],
    ];

    private const RATE_DECIMALS = 5;

    /**
     * @param string $system Vacío si la línea no paga ISC
     * @param float  $factor 1 + tasa si depende del valor de venta, 1 si no
     * @param float  $fixed  Importe que no depende del valor de venta
     */
    private function __construct(
        private readonly string $system,
        private readonly float $factor,
        private readonly float $fixed
    ) {
    }

    /**
     * @throws TotalsException
     */
    public static function fromLine(SaleDetail $line, Operation $operation): self
    {
        $system = (string)$line->getSistemaIsc();
        $given = array_filter([
            'porcentajeIsc' => $line->getPorcentajeIsc(),
            'baseIsc' => $line->getBaseIsc(),
            'isc' => $line->getIsc(),
        ]);
        if ($system === '' && $given === []) {
            return new self('', 1, 0);
        }

        $expected = self::INPUTS[$system] ?? throw new TotalsException('sistemaIsc debe ser 01, 02 o 03 (catálogo 08).');
        if (array_keys($given) !== $expected || min($given) < 0) {
            throw new TotalsException("en el ISC $system indicar solo ".implode(' y ', $expected).', mayor a cero.');
        }
        if (!in_array($operation, [Operation::Gravada, Operation::Exonerada, Operation::Inafecta], true)) {
            throw new TotalsException('el ISC solo se calcula en operaciones gravadas, exoneradas o inafectas.');
        }

        $rate = round((float)$line->getPorcentajeIsc(), self::RATE_DECIMALS) / 100;

        return match ($system) {
            self::BY_VALUE => new self($system, 1 + $rate, 0),
            self::FIXED => new self($system, 1, round((float)$line->getIsc(), 2)),
            default => new self($system, 1, round((float)$line->getBaseIsc() * $rate, 2)),
        };
    }

    /**
     * 1 + tasa si depende del valor de venta, 1 si no.
     */
    public function factor(): float
    {
        return $this->factor;
    }

    /**
     * Importe de la línea que no depende del valor de venta.
     */
    public function fixed(): float
    {
        return $this->fixed;
    }

    public function fromValue(float $value): float
    {
        return round($value * ($this->factor - 1) + $this->fixed, 2);
    }

    /**
     * Valor de venta contenido en un importe con ISC y sin IGV.
     *
     * @throws TotalsException Si el ISC no deja valor de venta
     */
    public function valueOf(float $amount): float
    {
        $value = round(($amount - $this->fixed) / $this->factor, 2);
        if ($value < 0.01) {
            throw new TotalsException('el ISC debe ser menor al importe de la línea.');
        }

        return $value;
    }

    /**
     * Completa la línea, si paga ISC.
     */
    public function fill(SaleDetail $line, float $value, float $amount): void
    {
        if ($this->system === '') {
            return;
        }

        $line->setIsc($amount);
        if ($this->system !== self::BY_RETAIL_PRICE) {
            $line->setBaseIsc($value);
        }
        // SUNAT compara el importe con la base por la tasa (3108), también si es un monto fijo.
        $rate = $this->system === self::FIXED ? $amount / $value * 100 : (float)$line->getPorcentajeIsc();
        $line->setPorcentajeIsc(round($rate, self::RATE_DECIMALS));
    }
}
