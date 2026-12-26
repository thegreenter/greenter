<?php

declare(strict_types=1);

namespace Tests\Greenter\Totals;

use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Totals\AmountInWords;
use Greenter\Totals\TotalsCalculator;
use Greenter\Totals\TotalsException;
use PHPUnit\Framework\TestCase;

class TotalsCalculatorTest extends TestCase
{
    use TotalsTestTrait;

    private TotalsCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new TotalsCalculator();
    }

    public function testFromPrice(): void
    {
        $invoice = $this->calculator->calculate(self::invoice([self::price(9.99, '10', 3)]));

        $line = $invoice->getItems()[0];
        $this->assertSame(9.99, $line->getPrecioUnitario());
        $this->assertSame(8.4661016949, $line->getValorUnitario());
        $this->assertSame(25.4, $line->getValorVenta());
        $this->assertSame(25.4, $line->getBaseIgv());
        $this->assertSame(18.0, $line->getPorcentajeIgv());
        $this->assertSame(4.57, $line->getIgv());
        $this->assertSame(4.57, $line->getTotalImpuestos());
        $this->assertSame(25.4, $invoice->getTotalGravadas());
        $this->assertSame(4.57, $invoice->getIgv());
        $this->assertSame(4.57, $invoice->getTotalImpuestos());
        $this->assertSame(25.4, $invoice->getValorVenta());
        $this->assertSame(29.97, $invoice->getPrecioVenta());
        $this->assertSame(29.97, $invoice->getTotal());
        $this->assertNull($invoice->getTotalExoneradas());
        $this->assertNull($invoice->getTotalGratuitas());
        $this->assertNull($invoice->getIvap());
        $this->assertNull($invoice->getIcbper());
    }

    public function testFromValue(): void
    {
        $invoice = $this->calculator->calculate(self::invoice([
            self::line(['valorUnitario' => 33.333, 'cantidad' => 7.5]),
        ]));

        $line = $invoice->getItems()[0];
        $this->assertSame(33.333, $line->getValorUnitario());
        $this->assertSame(39.33294, $line->getPrecioUnitario());
        $this->assertSame(250.0, $invoice->getValorVenta());
        $this->assertSame(45.0, $invoice->getIgv());
        $this->assertSame(295.0, $invoice->getTotal());
    }

    public function testOperations(): void
    {
        $invoice = $this->calculator->calculate(self::invoice([
            self::price(118),
            self::price(50, '20'),
            self::price(30, '30'),
            self::price(20, '40'),
            self::free(10, '11', 2),
            self::free(5, '31'),
            self::line(['precioUnitario' => 0.2, 'cantidad' => 3, 'icbper' => 1.5]),
        ]));

        $this->assertSame(100.51, $invoice->getTotalGravadas());
        $this->assertSame(18.09, $invoice->getIgv());
        $this->assertSame(50.0, $invoice->getTotalExoneradas());
        $this->assertSame(30.0, $invoice->getTotalInafectas());
        $this->assertSame(20.0, $invoice->getTotalExportacion());
        $this->assertNull($invoice->getBaseIvap());
        $this->assertNull($invoice->getIvap());
        $this->assertSame(25.0, $invoice->getTotalGratuitas());
        $this->assertSame(3.6, $invoice->getIgvGratuitas());
        $this->assertSame(1.5, $invoice->getIcbper());
        $this->assertSame(19.59, $invoice->getTotalImpuestos());
        $this->assertSame(200.51, $invoice->getValorVenta());
        $this->assertSame(220.1, $invoice->getTotal());

        $free = $invoice->getItems()[4];
        $this->assertSame([0.0, 0.0], [$free->getValorUnitario(), $free->getPrecioUnitario()]);
        $this->assertSame([20.0, 3.6, 18.0], [$free->getValorVenta(), $free->getIgv(), $free->getPorcentajeIgv()]);
        $bag = $invoice->getItems()[6];
        $this->assertSame([0.09, 1.59], [$bag->getIgv(), $bag->getTotalImpuestos()]);
    }

    /**
     * Los ejemplos de `docs/calculo.md`.
     */
    public function testDocumentedExamples(): void
    {
        $rounding = $this->calculator->calculate(self::invoice([self::price(1.99), self::price(1.99), self::price(1.99)]));
        $complete = $this->calculator->calculate(self::invoice([
            self::price(118, '10', 2),
            self::price(50, '20'),
            self::free(10, '11'),
            self::line(['precioUnitario' => 0.2, 'cantidad' => 3, 'icbper' => 1.5]),
        ]));

        $amounts = static fn (SaleDetail $line): array => [$line->getValorVenta(), $line->getIgv()];
        $this->assertSame([[1.69, 0.3], [1.68, 0.31], [1.69, 0.3]], array_map($amounts, $rounding->getItems()));
        $this->assertSame([5.06, 0.91, 5.97], [$rounding->getValorVenta(), $rounding->getIgv(), $rounding->getTotal()]);
        $this->assertSame([[200.0, 36.0], [50.0, 0.0], [10.0, 1.8], [0.51, 0.09]], array_map($amounts, $complete->getItems()));
        $this->assertSame([200.51, 36.09, 1.8], [$complete->getTotalGravadas(), $complete->getIgv(), $complete->getIgvGratuitas()]);
        $this->assertSame([37.59, 250.51], [$complete->getTotalImpuestos(), $complete->getValorVenta()]);
        $this->assertSame(288.1, $complete->getTotal());
        $this->assertSame('SON DOSCIENTOS OCHENTA Y OCHO CON 10/100 SOLES', $complete->getLeyendas()[0]->getValor());
    }

    /**
     * El ejemplo de descuentos de `docs/calculo.md`.
     */
    public function testDocumentedDiscounts(): void
    {
        $line = self::line(['precioUnitario' => 1180, 'descuentos' => [self::factor('00', 0.1), self::monto('01', 12)]]);
        $invoice = self::invoice([$line, self::price(500, '20')])->setDescuentos([self::factor('02', 0.05), self::monto('03', 20)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([900.0, 162.0], [$result->getItems()[0]->getValorVenta(), $result->getItems()[0]->getIgv()]);
        $this->assertSame([855.0, 153.9, 1355.0], [$result->getTotalGravadas(), $result->getIgv(), $result->getValorVenta()]);
        $this->assertSame([1508.9, 32.0, 1476.9], [$result->getPrecioVenta(), $result->getOtrosDescuentos(), $result->getTotal()]);
    }

    /**
     * El ejemplo del recargo al consumo de `docs/calculo.md`.
     */
    public function testDocumentedTip(): void
    {
        $invoice = self::invoice([self::price(59, '10', 2)])->setCargos([self::factor('46', 0.1)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([100.0, 18.0, 118.0], [$result->getValorVenta(), $result->getIgv(), $result->getPrecioVenta()]);
        $this->assertSame([10.0, 128.0], [$result->getOtrosCargos(), $result->getTotal()]);
    }

    public function testIvap(): void
    {
        $invoice = $this->calculator->calculate(self::invoice([self::price(104, '17'), self::free(50, '17')]));

        $this->assertSame([100.0, 4.0], [$invoice->getBaseIvap(), $invoice->getIvap()]);
        $this->assertSame([50.0, 2.0], [$invoice->getTotalGratuitas(), $invoice->getIgvGratuitas()]);
        $this->assertSame([0.0, 4.0, 104.0], [$invoice->getIgv(), $invoice->getTotalImpuestos(), $invoice->getTotal()]);
    }

    /**
     * @testWith ["17", 4]
     *           ["40", 0]
     */
    public function testFreeIvapAndExport(string $code, float $tax): void
    {
        $invoice = $this->calculator->calculate(self::invoice([self::free(100, $code)]));

        $this->assertSame([100.0, $tax], [$invoice->getTotalGratuitas(), $invoice->getIgvGratuitas()]);
        $this->assertNull($invoice->getBaseIvap());
        $this->assertNull($invoice->getTotalExportacion());
        $this->assertSame(0.0, $invoice->getTotal());
    }

    public function testCustomRate(): void
    {
        $lines = [self::price(110)->setPorcentajeIgv(10), self::price(50, '20')];

        $invoice = $this->calculator->calculate(self::invoice($lines));

        $this->assertSame(100.0, $invoice->getTotalGravadas());
        $this->assertSame(10.0, $invoice->getIgv());
    }

    /**
     * Redondeando cada línea por separado, la base sería 676.00 y SUNAT rechaza el comprobante (3291).
     */
    public function testRoundingIsNotAccumulated(): void
    {
        $lines = array_map(static fn (): SaleDetail => self::price(1.99), range(1, 400));

        $invoice = $this->calculator->calculate(self::invoice($lines));

        $this->assertSame(674.58, $invoice->getTotalGravadas());
        $this->assertSame(121.42, $invoice->getIgv());
        $this->assertSame(796.0, $invoice->getTotal());
        $bases = array_unique(array_map(static fn (SaleDetail $line) => $line->getValorVenta(), $invoice->getItems()));
        sort($bases);
        $this->assertSame([1.68, 1.69], $bases);
    }

    /**
     * @dataProvider sourceProvider
     */
    public function testLinesMatchTotals(string $source): void
    {
        for ($seed = 1; $seed <= 20; $seed++) {
            $invoice = $this->calculator->calculate(self::invoice(self::randomLines($seed, 300, $source)));

            $value = $tax = $charged = $taxed = 0;
            foreach ($invoice->getItems() as $line) {
                $value += $line->getValorVenta();
                $tax += $line->getIgv();
                $taxed += $line->getAfectacionIgv() === '10' ? $line->getValorVenta() : 0;
                $charged += round($line->getCantidad() * $line->getPrecioUnitario(), 2);
                $this->assertEqualsWithDelta($line->getBaseIgv() * $line->getPorcentajeIgv() / 100, $line->getIgv(), 0.02);
            }

            $this->assertSame(round($value, 2), $invoice->getValorVenta());
            $this->assertSame(round($tax, 2), $invoice->getIgv());
            $this->assertEqualsWithDelta($taxed * 0.18, $invoice->getIgv(), 0.011);
            if ($source === 'precioUnitario') {
                $this->assertSame(round($charged, 2), $invoice->getTotal());
            }
        }
    }

    public function sourceProvider(): array
    {
        return [['precioUnitario'], ['valorUnitario']];
    }

    public function testMinimumLinesHaveBase(): void
    {
        $lines = array_map(static fn (): SaleDetail => self::price(0.01), range(1, 60));
        $lines[] = self::price(118);

        $invoice = $this->calculator->calculate(self::invoice($lines));

        foreach ($invoice->getItems() as $line) {
            $this->assertGreaterThanOrEqual(0.01, $line->getValorVenta());
        }
        $this->assertSame(118.6, $invoice->getTotal());
        $this->assertSame(100.51, $invoice->getTotalGravadas());
    }

    public function testDoesNotModifyDocument(): void
    {
        $line = self::price(118);
        $note = (new Note())->setMotivo('ANULACION');
        $note->setMoneda('PEN')->setItems([$line]);

        $result = $this->calculator->calculate($note);

        $this->assertInstanceOf(Note::class, $result);
        $this->assertSame('ANULACION', $result->getMotivo());
        $this->assertSame(118.0, $result->getTotal());
        $this->assertSame(100.0, $result->getValorVenta());
        $this->assertNull($note->getTotal());
        $this->assertNull($note->getLeyendas());
        $this->assertNull($line->getValorVenta());
    }

    /**
     * @dataProvider lineDiscountProvider
     *
     * @param float[]                       $amounts Valor de venta, IGV, valor unitario y precio unitario
     * @param array{?float, float, float}[] $charges Factor, base y monto
     */
    public function testLineDiscounts(array $fields, array $amounts, array $charges, float $total, ?float $others): void
    {
        $result = $this->calculator->calculate(self::invoice([self::line($fields)]));
        $line = $result->getItems()[0];

        $this->assertSame($amounts, [$line->getValorVenta(), $line->getIgv(), $line->getValorUnitario(), $line->getPrecioUnitario()]);
        $this->assertSame($charges, self::charges($line->getDescuentos()));
        $this->assertSame($total, $result->getTotal());
        $this->assertSame($others, $result->getOtrosDescuentos());
    }

    public function lineDiscountProvider(): array
    {
        $price = ['precioUnitario' => 118, 'cantidad' => 2];
        $value = ['valorUnitario' => 100, 'cantidad' => 2];

        return [
            'precio, factor' => [
                $price + ['descuentos' => [self::factor('00', 0.1)]], [180.0, 32.4, 100.0, 106.2], [[0.1, 200.0, 20.0]], 212.4, null,
            ],
            'precio, monto con IGV' => [
                $price + ['descuentos' => [self::monto('00', 23.6)]], [180.0, 32.4, 100.0, 106.2], [[null, 200.0, 20.0]], 212.4, null,
            ],
            'valor, monto sin IGV' => [
                $value + ['descuentos' => [self::monto('00', 20)]], [180.0, 32.4, 100.0, 106.2], [[null, 200.0, 20.0]], 212.4, null,
            ],
            'factor de 5 decimales' => [
                $value + ['descuentos' => [self::factor('00', 1 / 3)]], [133.33, 24.0, 100.0, 78.665], [[0.33333, 200.0, 66.67]], 157.33, null,
            ],
            'no baja el IGV' => [
                $price + ['descuentos' => [self::monto('01', 10)]], [200.0, 36.0, 100.0, 113.0], [[null, 236.0, 10.0]], 226.0, 10.0,
            ],
            'ambos' => [
                $price + ['descuentos' => [self::factor('00', 0.1), self::factor('01', 0.5)]],
                [180.0, 32.4, 100.0, 53.1], [[0.1, 200.0, 20.0], [0.5, 212.4, 106.2]], 106.2, 106.2,
            ],
        ];
    }

    public function testGlobalDiscounts(): void
    {
        $charges = [self::factor('02', 0.1), self::monto('03', 20)];
        $invoice = self::invoice([self::price(1180), self::price(500, '20')])->setDescuentos($charges);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([900.0, 500.0, 162.0], [$result->getTotalGravadas(), $result->getTotalExoneradas(), $result->getIgv()]);
        $this->assertSame([1400.0, 1562.0], [$result->getValorVenta(), $result->getPrecioVenta()]);
        $this->assertSame([20.0, 1542.0], [$result->getOtrosDescuentos(), $result->getTotal()]);
        $this->assertSame([[0.1, 1000.0, 100.0], [null, 1562.0, 20.0]], self::charges($result->getDescuentos()));
        $this->assertNull($charges[0]->getMonto());
        $this->assertSame([1000.0, 180.0], [$result->getItems()[0]->getValorVenta(), $result->getItems()[0]->getIgv()]);
    }

    public function testGlobalDiscountOnIvap(): void
    {
        $invoice = self::invoice([self::price(1040, '17')])->setDescuentos([self::factor('02', 0.1)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([900.0, 36.0, 936.0], [$result->getBaseIvap(), $result->getIvap(), $result->getTotal()]);
    }

    /**
     * @dataProvider lineChargeProvider
     *
     * @param float[]                       $amounts Valor de venta, IGV y precio unitario
     * @param array{?float, float, float}[] $charges Factor, base y monto: cargos y luego descuentos
     */
    public function testLineCharges(array $fields, array $amounts, array $charges, float $total, ?float $others): void
    {
        $result = $this->calculator->calculate(self::invoice([self::line($fields + ['cantidad' => 2])]));
        $line = $result->getItems()[0];

        $this->assertSame($amounts, [$line->getValorVenta(), $line->getIgv(), $line->getPrecioUnitario()]);
        $this->assertSame(100.0, $line->getValorUnitario());
        $this->assertSame($charges, self::charges([...$line->getCargos(), ...$line->getDescuentos() ?? []]));
        $this->assertSame([$total, $others], [$result->getTotal(), $result->getOtrosCargos()]);
    }

    public function lineChargeProvider(): array
    {
        $price = ['precioUnitario' => 118];
        $value = ['valorUnitario' => 100];

        return [
            'precio, factor' => [
                $price + ['cargos' => [self::factor('47', 0.1)]], [220.0, 39.6, 129.8], [[0.1, 200.0, 20.0]], 259.6, null,
            ],
            'precio, monto con IGV' => [
                $price + ['cargos' => [self::monto('47', 23.6)]], [220.0, 39.6, 129.8], [[null, 200.0, 20.0]], 259.6, null,
            ],
            'valor, monto sin IGV' => [
                $value + ['cargos' => [self::monto('47', 20)]], [220.0, 39.6, 129.8], [[null, 200.0, 20.0]], 259.6, null,
            ],
            'con descuento' => [
                $price + ['cargos' => [self::factor('47', 0.1)], 'descuentos' => [self::factor('00', 0.25)]],
                [170.0, 30.6, 100.3], [[0.1, 200.0, 20.0], [0.25, 200.0, 50.0]], 200.6, null,
            ],
            'no sube el IGV' => [
                $price + ['cargos' => [self::monto('48', 10)]], [200.0, 36.0, 123.0], [[null, 236.0, 10.0]], 246.0, 10.0,
            ],
            'no cambian el IGV' => [
                $price + ['cargos' => [self::monto('48', 10)], 'descuentos' => [self::monto('01', 30)]],
                [200.0, 36.0, 108.0], [[null, 236.0, 10.0], [null, 236.0, 30.0]], 216.0, 10.0,
            ],
        ];
    }

    public function testGlobalCharges(): void
    {
        $invoice = self::invoice([self::price(1180), self::price(500, '20')])
            ->setDescuentos([self::factor('02', 0.05), self::factor('03', 0.1)])
            ->setCargos([self::factor('49', 0.15), self::factor('46', 0.1), self::monto('45', 2), self::monto('50', 5)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([1100.0, 198.0, 1600.0], [$result->getTotalGravadas(), $result->getIgv(), $result->getValorVenta()]);
        $this->assertSame(
            [[0.15, 1000.0, 150.0], [0.1, 1600.0, 160.0], [null, 1798.0, 2.0], [null, 1798.0, 5.0]],
            self::charges($result->getCargos())
        );
        $this->assertSame([[0.05, 1000.0, 50.0], [0.1, 1798.0, 179.8]], self::charges($result->getDescuentos()));
        $this->assertSame([167.0, 179.8], [$result->getOtrosCargos(), $result->getOtrosDescuentos()]);
        $this->assertSame([1798.0, 1785.2], [$result->getPrecioVenta(), $result->getTotal()]);
    }

    /**
     * @dataProvider iscProvider
     *
     * @param array{float, float, float}        $isc     Base, tasa y monto
     * @param array{float, float, float, float} $amounts Valor de venta, base IGV, IGV y total de impuestos
     * @param array{float, float}               $units   Valor y precio unitario
     */
    public function testIsc(array $fields, array $isc, array $amounts, array $units, float $total): void
    {
        $result = $this->calculator->calculate(self::invoice([self::line($fields + ['cantidad' => 10])]));
        $line = $result->getItems()[0];

        $this->assertSame($isc, [$line->getBaseIsc(), $line->getPorcentajeIsc(), $line->getIsc()]);
        $this->assertSame($amounts, [$line->getValorVenta(), $line->getBaseIgv(), $line->getIgv(), $line->getTotalImpuestos()]);
        $this->assertSame($units, [$line->getValorUnitario(), $line->getPrecioUnitario()]);
        $this->assertSame([$isc[0], $isc[2]], [$result->getBaseIsc(), $result->getIsc()]);
        $this->assertSame([$amounts[3], $total], [$result->getTotalImpuestos(), $result->getTotal()]);
    }

    public function iscProvider(): array
    {
        $byValue = ['sistemaIsc' => '01', 'porcentajeIsc' => 10];
        $fixed = ['sistemaIsc' => '02', 'isc' => 22.5];
        $retail = ['sistemaIsc' => '03', 'porcentajeIsc' => 10, 'baseIsc' => 1500];

        return [
            'al valor, con valor' => [
                $byValue + ['valorUnitario' => 100], [1000.0, 10.0, 100.0], [1000.0, 1100.0, 198.0, 298.0], [100.0, 129.8], 1298.0,
            ],
            'al valor, con precio' => [
                $byValue + ['precioUnitario' => 129.8], [1000.0, 10.0, 100.0], [1000.0, 1100.0, 198.0, 298.0], [100.0, 129.8], 1298.0,
            ],
            'monto fijo, con valor' => [
                $fixed + ['valorUnitario' => 100], [1000.0, 2.25, 22.5], [1000.0, 1022.5, 184.05, 206.55], [100.0, 120.655], 1206.55,
            ],
            'monto fijo, con precio' => [
                $fixed + ['precioUnitario' => 120.655], [1000.0, 2.25, 22.5], [1000.0, 1022.5, 184.05, 206.55], [100.0, 120.655], 1206.55,
            ],
            'precio al público, con valor' => [
                $retail + ['valorUnitario' => 100], [1500.0, 10.0, 150.0], [1000.0, 1150.0, 207.0, 357.0], [100.0, 135.7], 1357.0,
            ],
            'precio al público, con precio' => [
                $retail + ['precioUnitario' => 135.7], [1500.0, 10.0, 150.0], [1000.0, 1150.0, 207.0, 357.0], [100.0, 135.7], 1357.0,
            ],
            'exonerada' => [
                $byValue + ['precioUnitario' => 110, 'afectacionIgv' => '20'],
                [1000.0, 10.0, 100.0], [1000.0, 1100.0, 0.0, 100.0], [100.0, 110.0], 1100.0,
            ],
            'con descuento, con precio' => [
                $byValue + ['precioUnitario' => 129.8, 'descuentos' => [self::factor('00', 0.1)]],
                [900.0, 10.0, 90.0], [900.0, 990.0, 178.2, 268.2], [100.0, 116.82], 1168.2,
            ],
        ];
    }

    /**
     * El ejemplo del ISC de `docs/calculo.md`.
     */
    public function testDocumentedIsc(): void
    {
        $line = self::line(['precioUnitario' => 649, 'sistemaIsc' => '01', 'porcentajeIsc' => 10]);

        $result = $this->calculator->calculate(self::invoice([$line]));

        $this->assertSame([500.0, 50.0, 99.0], [$result->getTotalGravadas(), $result->getIsc(), $result->getIgv()]);
        $this->assertSame([149.0, 649.0], [$result->getTotalImpuestos(), $result->getTotal()]);
    }

    /**
     * El descuento global y los anticipos no bajan el ISC.
     */
    public function testIscWithGlobals(): void
    {
        $line = self::line(['valorUnitario' => 1000, 'sistemaIsc' => '01', 'porcentajeIsc' => 10]);
        $invoice = self::invoice([$line])->setDescuentos([self::factor('02', 0.1)])->setAnticipos([self::prepayment(590)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([1000.0, 100.0], [$result->getBaseIsc(), $result->getIsc()]);
        $this->assertSame([400.0, 90.0, 190.0], [$result->getTotalGravadas(), $result->getIgv(), $result->getTotalImpuestos()]);
        $this->assertSame([900.0, 1180.0, 590.0], [$result->getValorVenta(), $result->getPrecioVenta(), $result->getTotal()]);
    }

    /**
     * Con precio, el cliente paga exactamente la suma de las líneas.
     */
    public function testRandomIsc(): void
    {
        $lines = self::randomLines(8, 400, 'precioUnitario', false, true);
        $expected = array_sum(array_map(static fn (SaleDetail $line) => round($line->getPrecioUnitario() * $line->getCantidad(), 2), $lines));

        $result = $this->calculator->calculate(self::invoice($lines));

        $this->assertEqualsWithDelta($expected, $result->getTotal(), 0.001);
        foreach ($result->getItems() as $line) {
            $this->assertEqualsWithDelta($line->getBaseIgv(), $line->getValorVenta() + $line->getIsc(), 0.001);
            $this->assertEqualsWithDelta((float)$line->getBaseIsc() * (float)$line->getPorcentajeIsc() / 100, (float)$line->getIsc(), 0.02);
        }
    }

    /**
     * @dataProvider otherTaxesProvider
     *
     * @param array{float, float, float} $others  Base, tasa y monto
     * @param array{float, float, float} $amounts Valor de venta, base IGV e IGV
     * @param array{float, float}        $units   Valor y precio unitario
     */
    public function testOtherTaxes(array $fields, array $others, array $amounts, array $units, float $taxes, float $total): void
    {
        $result = $this->calculator->calculate(self::invoice([self::line($fields + ['cantidad' => 10])]));
        $line = $result->getItems()[0];

        $this->assertSame($others, [$line->getBaseOtros(), $line->getPorcentajeOtros(), $line->getOtrosTributos()]);
        $this->assertSame($amounts, [$line->getValorVenta(), $line->getBaseIgv(), $line->getIgv()]);
        $this->assertSame($units, [$line->getValorUnitario(), $line->getPrecioUnitario()]);
        $this->assertSame([$others[0], $others[2]], [$result->getBaseOtros(), $result->getOtrosTributos()]);
        $this->assertSame([$taxes, $taxes, $total], [$line->getTotalImpuestos(), $result->getTotalImpuestos(), $result->getTotal()]);
    }

    public function otherTaxesProvider(): array
    {
        $isc = ['sistemaIsc' => '01', 'porcentajeIsc' => 10];
        $rate = [[1000.0, 2.0, 20.0], [1000.0, 1000.0, 180.0], [100.0, 120.0], 200.0, 1200.0];
        $fixed = [[1000.0, 1.5, 15.0], [1000.0, 1000.0, 180.0], [100.0, 119.5], 195.0, 1195.0];
        $both = [[1000.0, 2.0, 20.0], [1000.0, 1100.0, 198.0], [100.0, 131.8], 318.0, 1318.0];

        return [
            'tasa, con valor' => [['valorUnitario' => 100, 'porcentajeOtros' => 2], ...$rate],
            'tasa, con precio' => [['precioUnitario' => 120, 'porcentajeOtros' => 2], ...$rate],
            'monto, con valor' => [['valorUnitario' => 100, 'otrosTributos' => 15], ...$fixed],
            'monto, con precio' => [['precioUnitario' => 119.5, 'otrosTributos' => 15], ...$fixed],
            'con isc y valor' => [['valorUnitario' => 100, 'porcentajeOtros' => 2] + $isc, ...$both],
            'con isc y precio' => [['precioUnitario' => 131.8, 'porcentajeOtros' => 2] + $isc, ...$both],
            'con descuento' => [
                ['precioUnitario' => 120, 'porcentajeOtros' => 2, 'descuentos' => [self::factor('00', 0.1)]],
                [900.0, 2.0, 18.0], [900.0, 900.0, 162.0], [100.0, 108.0], 180.0, 1080.0,
            ],
        ];
    }

    /**
     * @testWith [10.07, 0.1, null, 10, -0.07]
     *           [10.1, 0.1, null, 10.1, null]
     *           [10.99, 1, null, 10, -0.99]
     *           [0.07, 0.1, null, 0.07, null]
     *           [10.07, 0, null, 10.07, null]
     *           [10.07, 0, -0.07, 10, -0.07]
     *           [10.07, 0.1, 0.03, 10.1, 0.03]
     */
    public function testRounding(float $price, float $roundTo, ?float $given, float $total, ?float $rounding): void
    {
        $result = (new TotalsCalculator($roundTo))->calculate(self::invoice([self::price($price)])->setRedondeo($given));

        $this->assertSame([$total, $rounding], [$result->getTotal(), $result->getRedondeo()]);
        $this->assertSame($price, $result->getPrecioVenta());
        $this->assertSame(AmountInWords::format($total, 'PEN'), $result->getLeyendas()[0]->getValor());
    }

    /**
     * @testWith [-0.1]
     *           [1.5]
     */
    public function testInvalidRoundTo(float $roundTo): void
    {
        $this->expectException(TotalsException::class);
        new TotalsCalculator($roundTo);
    }

    /**
     * @dataProvider prepaymentProvider
     *
     * @param array{string, float} $discount Código y monto del descuento generado
     * @param array<string, float> $totals
     */
    public function testPrepayments(array $line, float $prepaid, array $discount, array $totals): void
    {
        $invoice = self::invoice([self::line($line)])
            ->setAnticipos([self::prepayment($prepaid - 1), self::prepayment(1, 'F001-22')]);

        $result = $this->calculator->calculate($invoice);

        $charge = $result->getDescuentos()[0];
        $this->assertCount(1, $result->getDescuentos());
        $this->assertSame($discount, [$charge->getCodigo(), $charge->getMonto()]);
        $this->assertSame($charge->getBase(), $charge->getMonto());
        $this->assertSame($prepaid, $result->getTotalAnticipos());
        foreach ($totals as $field => $value) {
            $this->assertSame($value, $result->{'get'.ucfirst($field)}(), $field);
        }
        $this->assertNull($invoice->getDescuentos());
    }

    public function prepaymentProvider(): array
    {
        return [
            'gravada' => [['precioUnitario' => 2360], 1180.0, ['04', 1000.0], [
                'totalGravadas' => 1000.0, 'igv' => 180.0, 'totalImpuestos' => 180.0,
                'valorVenta' => 2000.0, 'precioVenta' => 2360.0, 'total' => 1180.0,
            ]],
            'todo pagado' => [['valorUnitario' => 0.33, 'cantidad' => 10], 3.89, ['04', 3.3], [
                'totalGravadas' => 0.0, 'igv' => 0.0, 'precioVenta' => 3.89, 'total' => 0.0,
            ]],
            'ivap' => [['precioUnitario' => 208, 'afectacionIgv' => '17'], 104.0, ['04', 100.0], [
                'baseIvap' => 100.0, 'ivap' => 4.0, 'totalImpuestos' => 4.0, 'total' => 104.0,
            ]],
            'exonerada' => [['precioUnitario' => 200, 'afectacionIgv' => '20'], 50.0, ['05', 50.0], [
                'totalExoneradas' => 150.0, 'valorVenta' => 200.0, 'total' => 150.0,
            ]],
            'inafecta' => [['precioUnitario' => 200, 'afectacionIgv' => '30'], 50.0, ['06', 50.0], ['totalInafectas' => 150.0, 'total' => 150.0]],
            'exportación' => [['precioUnitario' => 200, 'afectacionIgv' => '40'], 50.0, ['06', 50.0], ['totalExportacion' => 200.0, 'total' => 150.0]],
        ];
    }

    public function testMixedPrepayments(): void
    {
        $invoice = self::invoice([self::price(1180), self::price(500, '20')])
            ->setAnticipos([self::prepayment(690)])
            ->setDescuentos([self::monto('05', 100), self::monto('04', 590), self::factor('02', 0.1), self::monto('03', 20)])
            ->setCargos([self::factor('46', 0.1)]);

        $result = $this->calculator->calculate($invoice);

        $this->assertSame([400.0, 72.0, 400.0], [$result->getTotalGravadas(), $result->getIgv(), $result->getTotalExoneradas()]);
        $this->assertSame([1400.0, 1562.0], [$result->getValorVenta(), $result->getPrecioVenta()]);
        $this->assertSame([140.0, 20.0, 992.0], [$result->getOtrosCargos(), $result->getOtrosDescuentos(), $result->getTotal()]);
        $this->assertSame(
            ['02' => 100.0, '03' => 20.0, '05' => 100.0, '04' => 500.0],
            array_combine(
                array_map(static fn (Charge $charge) => $charge->getCodigo(), $result->getDescuentos()),
                array_map(static fn (Charge $charge) => $charge->getMonto(), $result->getDescuentos())
            )
        );
    }

    /**
     * Ningún importe queda negativo, aunque el anticipo cubra casi todo.
     */
    public function testPrepaymentRounding(): void
    {
        for ($cents = 1; $cents <= 400; $cents++) {
            foreach ([0, 0.01, 0.02] as $pending) {
                $total = $this->calculator->calculate(self::invoice([self::line(['valorUnitario' => $cents / 100])]))->getTotal();
                $prepaid = round($total - $pending, 2);
                if ($prepaid <= 0) {
                    continue;
                }
                $invoice = self::invoice([self::line(['valorUnitario' => $cents / 100])])->setAnticipos([self::prepayment($prepaid)]);
                $result = $this->calculator->calculate($invoice);
                $this->assertGreaterThanOrEqual(0, min($result->getTotalGravadas(), $result->getIgv()));
                $this->assertEqualsWithDelta($pending, $result->getTotalGravadas() + $result->getIgv(), 0.0001);
                $this->assertEqualsWithDelta($pending, $result->getTotal(), 0.0001);
            }
        }
    }

    public function testNoteCharges(): void
    {
        $note = new Note();
        $note->setMoneda('PEN')->setOtrosCargos(20)->setItems([
            self::line(['precioUnitario' => 118, 'cantidad' => 2, 'cargos' => [self::factor('47', 0.1)]]),
        ]);

        $result = $this->calculator->calculate($note);
        $line = $result->getItems()[0];

        $this->assertSame([110.0, 129.8, null], [$line->getValorUnitario(), $line->getPrecioUnitario(), $line->getCargos()]);
        $this->assertSame([259.6, 20.0, 279.6], [$result->getPrecioVenta(), $result->getOtrosCargos(), $result->getTotal()]);
    }

    public function testNoteRejectsNegativeCharges(): void
    {
        $note = new Note();
        $note->setMoneda('PEN')->setOtrosCargos(-1)->setItems([self::price(1)]);

        $this->expectException(TotalsException::class);
        $this->calculator->calculate($note);
    }

    public function testNoteDiscount(): void
    {
        $line = self::line(['precioUnitario' => 118, 'cantidad' => 2, 'descuentos' => [self::factor('00', 0.1)]]);
        $note = new Note();
        $note->setMoneda('PEN')->setItems([$line]);

        $result = $this->calculator->calculate($note);
        $line = $result->getItems()[0];

        $this->assertSame([90.0, 106.2, 180.0], [$line->getValorUnitario(), $line->getPrecioUnitario(), $line->getValorVenta()]);
        $this->assertNull($line->getDescuentos());
        $this->assertSame(212.4, $result->getTotal());
    }

    /**
     * @testWith ["descuentos", "01", "Línea 1: SUNAT no admite el descuento 01 en las notas, usar 00."]
     *           ["cargos", "48", "Línea 1: SUNAT no admite el cargo 48 en las notas, usar 47"]
     */
    public function testNoteRejectsAdjustmentsAfterTax(string $field, string $code, string $message): void
    {
        $note = new Note();
        $note->setMoneda('PEN')->setItems([self::line(['precioUnitario' => 118, $field => [self::monto($code, 1)]])]);

        $this->expectException(TotalsException::class);
        $this->expectExceptionMessage($message);
        $this->calculator->calculate($note);
    }

    /**
     * Las líneas suman los totales, también con descuentos y cargos.
     */
    public function testRandomAdjustments(): void
    {
        foreach (['precioUnitario', 'valorUnitario'] as $source) {
            $result = $this->calculator->calculate(self::invoice(self::randomLines(7, 500, $source, true)));
            $value = $taxes = 0.0;
            foreach ($result->getItems() as $line) {
                $value += $line->getValorVenta();
                $taxes += $line->getIgv();
                foreach ([...$line->getDescuentos() ?? [], ...$line->getCargos() ?? []] as $charge) {
                    $this->assertEqualsWithDelta($charge->getBase() * $charge->getFactor(), $charge->getMonto(), 0.03);
                }
            }
            $this->assertEqualsWithDelta($result->getValorVenta(), $value, 0.001);
            $this->assertEqualsWithDelta($result->getIgv(), $taxes, 0.001);
        }
    }

    /**
     * @param Charge[] $charges
     *
     * @return array{?float, ?float, ?float}[]
     */
    private static function charges(array $charges): array
    {
        return array_map(static fn (Charge $charge) => [$charge->getFactor(), $charge->getBase(), $charge->getMonto()], $charges);
    }

    public function testAddsAmountInWords(): void
    {
        $invoice = self::invoice([self::price(118)]);
        $invoice->setMoneda('USD')->setLeyendas([(new Legend())->setCodigo('2006')->setValor('DETRACCIÓN')]);

        $legends = $this->calculator->calculate($invoice)->getLeyendas();

        $this->assertSame(['1000', '2006'], array_map(static fn (Legend $legend) => $legend->getCodigo(), $legends));
        $this->assertSame('SON CIENTO DIECIOCHO CON 00/100 DÓLARES AMERICANOS', $legends[0]->getValor());
    }

    public function testKeepsAmountInWords(): void
    {
        $legend = (new Legend())->setCodigo('1000')->setValor('CIENTO DIECIOCHO SOLES');
        $invoice = self::invoice([self::price(118)]);
        $invoice->setMoneda(null)->setLeyendas([$legend]);

        $this->assertSame([$legend], $this->calculator->calculate($invoice)->getLeyendas());
    }

    /**
     * @dataProvider errorProvider
     */
    public function testErrors(Invoice $invoice, string $message): void
    {
        $this->expectException(TotalsException::class);
        $this->expectExceptionMessage($message);
        $this->calculator->calculate($invoice);
    }

    public function errorProvider(): array
    {
        $line = static fn (array $fields) => self::invoice([self::price(1), self::line($fields)]);

        $discount = static fn (Charge ...$charges) => $line(['precioUnitario' => 10, 'descuentos' => $charges]);
        $prepaid = static fn (array $lines, Prepayment ...$prepayments) => self::invoice($lines)->setAnticipos($prepayments);
        $noCurrency = self::invoice([self::price(1)]);
        $noCurrency->setMoneda(null);

        return [
            'sin moneda' => [$noCurrency, 'Falta la moneda'],
            'sin líneas' => [self::invoice([]), 'no tiene líneas'],
            'ya calculado' => [self::invoice([self::price(1)])->setTotal(1), 'El documento ya tiene total'],
            'línea calculada' => [$line(['precioUnitario' => 1, 'igv' => 1]), 'Línea 2: ya tiene igv'],
            'redondeo mayor' => [self::invoice([self::price(10)])->setRedondeo(-1.01), 'El redondeo debe ser de 1.00 como máximo'],
            'redondeo negativo' => [self::invoice([self::price(0.5)])->setRedondeo(-0.51), 'no dejar un total negativo'],
            'total de anticipos' => [self::invoice([self::price(1)])->setTotalAnticipos(5), 'ya tiene totalAnticipos'],
            'anticipo sin total' => [$prepaid([self::price(10)], self::prepayment(1), self::prepayment(0)), 'Anticipo 2: el total debe ser mayor'],
            'anticipo mayor' => [$prepaid([self::price(10)], self::prepayment(10.01)), 'Los anticipos (10.01) superan las operaciones de tipo Gravada (10)'],
            'anticipo mixto' => [$prepaid([self::price(10), self::price(10, '20')], self::prepayment(1)), 'Hay varios tipos de operación'],
            'anticipo mal repartido' => [
                $prepaid([self::price(10), self::price(10, '20')], self::prepayment(5))->setDescuentos([self::monto('04', 3), self::monto('05', 1)]),
                'deben sumar el total de los anticipos (5)',
            ],
            'anticipo sin líneas de su tipo' => [
                $prepaid([self::price(10)], self::prepayment(5))->setDescuentos([self::monto('05', 5)]),
                'El descuento 05 no corresponde a ninguna línea',
            ],
            'anticipo con factor' => [
                $prepaid([self::price(10)], self::prepayment(5))->setDescuentos([self::factor('04', 0.5)]),
                'El descuento 04 debe tener un monto',
            ],
            'anticipo y descuento' => [
                $prepaid([self::price(10)], self::prepayment(9))->setDescuentos([self::monto('03', 2)]),
                'Los anticipos y descuentos superan el importe total',
            ],
            'descuento de anticipo sin anticipos' => [self::invoice([self::price(1)])->setDescuentos([self::monto('04', 1)]), 'usar 02 o 03'],
            'cargo sin código' => [$line(['precioUnitario' => 1, 'cargos' => [new Charge()]]), "Línea 2: el cargo '' no se calcula aquí, usar 47 o 48"],
            'cargo en porcentaje' => [
                $line(['precioUnitario' => 1, 'cargos' => [self::factor('47', 10)]]),
                'Línea 2: el factor del cargo 47 debe estar entre 0 y 1',
            ],
            'cargo en gratuita' => [
                $line(['valorGratuito' => 1, 'afectacionIgv' => '11', 'cargos' => [self::monto('48', 1)]]),
                'una operación gratuita no lleva descuentos ni cargos',
            ],
            'cargo de línea global' => [
                self::invoice([self::price(1)])->setCargos([self::factor('47', 0.1)]),
                "el cargo '47' no se calcula aquí, usar 45 o 46 o 49 o 50",
            ],
            'cargo global sin gravadas' => [self::invoice([self::price(1, '20')])->setCargos([self::factor('49', 0.1)]), 'usar 03 o 50'],
            'otros cargos' => [self::invoice([self::price(1)])->setOtrosCargos(1), 'ya tiene otrosCargos: usar cargos'],
            'descuento global en línea' => [$discount(self::factor('02', 0.1)), "Línea 2: el descuento '02' no se calcula aquí, usar 00 o 01"],
            'descuento repetido' => [$discount(self::factor('00', 0.1), self::factor('00', 0.1)), 'el descuento 00 está repetido'],
            'descuento sin importe' => [$discount(self::factor('00', 0)), 'indicar solo factor o monto'],
            'descuento con factor y monto' => [$discount(self::factor('00', 0.1)->setMonto(1)), 'indicar solo factor o monto'],
            'descuento calculado' => [$discount(self::factor('00', 0.1)->setBase(1)), 'indicar solo factor o monto'],
            'descuento total' => [$discount(self::factor('00', 1)), 'el descuento 00 debe ser menor al importe (10)'],
            'descuento en porcentaje' => [$discount(self::factor('01', 10)), 'el factor del descuento 01 debe estar entre 0 y 1'],
            'descuento negativo' => [$discount(self::monto('00', -1)), 'el descuento 00 debe ser positivo'],
            'descuento en gratuita' => [
                $line(['valorGratuito' => 1, 'afectacionIgv' => '11', 'descuentos' => [self::factor('00', 0.1)]]),
                'una operación gratuita no lleva descuentos',
            ],
            'descuento de línea global' => [self::invoice([self::price(1)])->setDescuentos([self::factor('00', 0.1)]), 'usar 02 o 03'],
            'global sin gravadas' => [self::invoice([self::price(1, '20')])->setDescuentos([self::factor('02', 0.1)]), 'usar 03'],
            'otros descuentos' => [self::invoice([self::price(1)])->setOtrosDescuentos(1), 'ya tiene otrosDescuentos'],
            'sin cantidad' => [$line(['precioUnitario' => 1, 'cantidad' => 0]), 'Línea 2: la cantidad'],
            'afectación' => [$line(['precioUnitario' => 1, 'afectacionIgv' => '99']), "Línea 2: la afectación al IGV '99'"],
            'sin precio' => [$line([]), 'Línea 2: indicar solo precioUnitario o valorUnitario'],
            'precio y valor' => [$line(['precioUnitario' => 1, 'valorUnitario' => 1]), 'indicar solo precioUnitario o valorUnitario'],
            'gratuita con precio' => [$line(['precioUnitario' => 1, 'afectacionIgv' => '11']), 'indicar solo valorGratuito'],
            'gravada gratuita' => [$line(['valorGratuito' => 1]), 'indicar solo precioUnitario o valorUnitario'],
            'precio negativo' => [$line(['precioUnitario' => -1]), 'precioUnitario por la cantidad debe ser 0.01 o más'],
            'importe mínimo' => [$line(['valorUnitario' => 0.001]), 'valorUnitario por la cantidad debe ser 0.01 o más'],
            'tasa en exonerada' => [$line(['precioUnitario' => 1, 'afectacionIgv' => '20', 'porcentajeIgv' => 18]), 'no paga IGV'],
            'tasas distintas' => [$line(['precioUnitario' => 1, 'porcentajeIgv' => 10.5]), 'mismo porcentajeIgv: 18, 10.5'],
            'ivap con gravada' => [self::invoice([self::price(104, '17'), self::price(118)]), 'todas deben tener la afectación 17'],
            'ivap con gratuita' => [self::invoice([self::price(104, '17'), self::free(10, '21')]), 'todas deben tener la afectación 17'],
            'tasas de ivap distintas' => [
                self::invoice([self::price(104, '17'), self::line(['precioUnitario' => 1, 'afectacionIgv' => '17', 'porcentajeIgv' => 5])]),
                'mismo porcentajeIgv: 4, 5',
            ],
            'total negativo' => [
                self::invoice([self::line(['precioUnitario' => 100, 'descuentos' => [self::monto('01', 50)]])])
                    ->setDescuentos([self::factor('02', 0.9)])
                    ->setLeyendas([(new Legend())->setCodigo('1000')->setValor('X')]),
                'Los anticipos y descuentos superan el importe total',
            ],
            'tasa cero' => [$line(['precioUnitario' => 1, 'porcentajeIgv' => 0]), 'porcentajeIgv debe ser mayor a 0'],
            'isc sin sistema' => [$line(['precioUnitario' => 1, 'porcentajeIsc' => 10]), 'Línea 2: sistemaIsc debe ser 01, 02 o 03'],
            'isc sin tasa' => [$line(['precioUnitario' => 1, 'sistemaIsc' => '01']), 'en el ISC 01 indicar solo porcentajeIsc'],
            'isc fijo con tasa' => [
                $line(['precioUnitario' => 1, 'sistemaIsc' => '02', 'porcentajeIsc' => 10, 'isc' => 1]), 'en el ISC 02 indicar solo isc',
            ],
            'isc sin base' => [
                $line(['precioUnitario' => 1, 'sistemaIsc' => '03', 'porcentajeIsc' => 10]), 'indicar solo porcentajeIsc y baseIsc',
            ],
            'isc negativo' => [$line(['precioUnitario' => 1, 'sistemaIsc' => '01', 'porcentajeIsc' => -1]), 'mayor a cero'],
            'isc mayor al precio' => [$line(['precioUnitario' => 1, 'sistemaIsc' => '02', 'isc' => 0.85]), 'el ISC debe ser menor al importe'],
            'isc en gratuita' => [
                $line(['valorGratuito' => 1, 'afectacionIgv' => '11', 'sistemaIsc' => '01', 'porcentajeIsc' => 10]), 'el ISC solo se calcula en',
            ],
            'isc del documento' => [self::invoice([self::price(1)])->setIsc(1), 'El documento ya tiene isc'],
            'otros tributos con dos importes' => [
                $line(['precioUnitario' => 1, 'porcentajeOtros' => 10, 'otrosTributos' => 0.1]), 'indicar solo porcentajeOtros u otrosTributos',
            ],
            'otros tributos con base' => [$line(['precioUnitario' => 1, 'baseOtros' => 1]), 'indicar solo porcentajeOtros u otrosTributos'],
            'otros tributos negativos' => [$line(['precioUnitario' => 1, 'otrosTributos' => -1]), 'mayor a cero'],
            'otros tributos mayores' => [$line(['precioUnitario' => 1, 'otrosTributos' => 1]), 'los otros tributos deben ser menores'],
            'otros tributos en exportación' => [
                $line(['precioUnitario' => 1, 'afectacionIgv' => '40', 'porcentajeOtros' => 1]), 'no se calculan en operaciones de exportación',
            ],
            'factor sin icbper' => [$line(['precioUnitario' => 1, 'factorIcbper' => 0.1]), 'Línea 2: tiene factorIcbper pero falta icbper'],
            'icbper' => [$line(['precioUnitario' => 1, 'cantidad' => 3, 'icbper' => 0.5]), 'cantidad por factorIcbper (1.5)'],
        ];
    }
}
