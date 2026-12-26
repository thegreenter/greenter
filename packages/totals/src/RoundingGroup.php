<?php

declare(strict_types=1);

namespace Greenter\Totals;

/**
 * Reparte el redondeo entre las líneas de una misma operación y tasa, para que sumen el total exacto.
 *
 * Cada línea recibe la diferencia entre el acumulado redondeado y lo ya repartido. Si cada una se redondea por
 * separado, el error se acumula y SUNAT rechaza el comprobante cuando pasa de 1.00 (3277, 3291).
 *
 * @internal
 */
final class RoundingGroup
{
    /**
     * Líneas con precio: total acumulado y base repartida.
     */
    private float $total = 0.0;
    private float $base = 0.0;

    /**
     * Líneas con valor: base acumulada e impuesto repartido.
     */
    private float $netBase = 0.0;
    private float $netTax = 0.0;

    public function __construct(private readonly float $rate)
    {
    }

    /**
     * @param float $total Importe de la línea con impuesto, 0.01 o más
     *
     * @return array{float, float} Base e impuesto
     */
    public function fromTotal(float $total): array
    {
        $this->total = round($this->total + $total, 2);
        $base = round(round($this->total / (1 + $this->rate / 100), 2) - $this->base, 2);
        // SUNAT rechaza una línea con base 0 (3105): la siguiente compensa la diferencia.
        $base = max($base, 0.01);
        $this->base = round($this->base + $base, 2);

        return [$base, round($total - $base, 2)];
    }

    /**
     * @param float $base Importe de la línea sin impuesto
     *
     * @return array{float, float} Base e impuesto
     */
    public function fromBase(float $base): array
    {
        $this->netBase = round($this->netBase + $base, 2);
        $tax = round(round($this->netBase * $this->rate / 100, 2) - $this->netTax, 2);
        $this->netTax = round($this->netTax + $tax, 2);

        return [$base, $tax];
    }
}
