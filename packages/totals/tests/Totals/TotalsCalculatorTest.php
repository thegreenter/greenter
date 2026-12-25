<?php

declare(strict_types=1);

namespace Tests\Greenter\Totals;

use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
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
            self::price(104, '17'),
            self::free(10, '11', 2),
            self::free(5, '31'),
            self::line(['precioUnitario' => 0.2, 'cantidad' => 3, 'icbper' => 1.5]),
        ]));

        $this->assertSame(100.51, $invoice->getTotalGravadas());
        $this->assertSame(18.09, $invoice->getIgv());
        $this->assertSame(50.0, $invoice->getTotalExoneradas());
        $this->assertSame(30.0, $invoice->getTotalInafectas());
        $this->assertSame(20.0, $invoice->getTotalExportacion());
        $this->assertSame(100.0, $invoice->getBaseIvap());
        $this->assertSame(4.0, $invoice->getIvap());
        $this->assertSame(25.0, $invoice->getTotalGratuitas());
        $this->assertSame(3.6, $invoice->getIgvGratuitas());
        $this->assertSame(1.5, $invoice->getIcbper());
        $this->assertSame(23.59, $invoice->getTotalImpuestos());
        $this->assertSame(300.51, $invoice->getValorVenta());
        $this->assertSame(324.1, $invoice->getTotal());

        $free = $invoice->getItems()[5];
        $this->assertSame([0.0, 0.0], [$free->getValorUnitario(), $free->getPrecioUnitario()]);
        $this->assertSame([20.0, 3.6, 18.0], [$free->getValorVenta(), $free->getIgv(), $free->getPorcentajeIgv()]);
        $bag = $invoice->getItems()[7];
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

    public function testFreeIvapAndExport(): void
    {
        $invoice = $this->calculator->calculate(self::invoice([self::free(100, '17'), self::free(10, '40')]));

        $this->assertSame(110.0, $invoice->getTotalGratuitas());
        $this->assertSame(4.0, $invoice->getIgvGratuitas());
        $this->assertNull($invoice->getBaseIvap());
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

    public function testNoteRejectsDiscountAfterTax(): void
    {
        $note = new Note();
        $note->setMoneda('PEN')->setItems([self::line(['precioUnitario' => 118, 'descuentos' => [self::monto('01', 1)]])]);

        $this->expectException(TotalsException::class);
        $this->expectExceptionMessage('Línea 1: SUNAT no admite el descuento 01 en las notas, usar 00.');
        $this->calculator->calculate($note);
    }

    /**
     * Las líneas suman los totales, también con descuentos.
     */
    public function testRandomDiscounts(): void
    {
        foreach (['precioUnitario', 'valorUnitario'] as $source) {
            $result = $this->calculator->calculate(self::invoice(self::randomLines(7, 500, $source, true)));
            $value = $taxes = 0.0;
            foreach ($result->getItems() as $line) {
                $value += $line->getValorVenta();
                $taxes += $line->getIgv();
                $charge = $line->getDescuentos()[0] ?? null;
                if ($charge) {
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
        $noCurrency = self::invoice([self::price(1)]);
        $noCurrency->setMoneda(null);

        return [
            'sin moneda' => [$noCurrency, 'Falta la moneda'],
            'sin líneas' => [self::invoice([]), 'no tiene líneas'],
            'ya calculado' => [self::invoice([self::price(1)])->setTotal(1), 'El documento ya tiene total'],
            'línea calculada' => [$line(['precioUnitario' => 1, 'igv' => 1]), 'Línea 2: ya tiene igv'],
            'anticipos' => [self::invoice([self::price(1)])->setTotalAnticipos(5), 'El documento usa totalAnticipos'],
            'cargo' => [$line(['precioUnitario' => 1, 'cargos' => [new Charge()]]), 'Línea 2: usa cargos'],
            'descuento global en línea' => [$discount(self::factor('02', 0.1)), "Línea 2: el descuento '02' no se calcula aquí, usar 00 o 01"],
            'descuento repetido' => [$discount(self::factor('00', 0.1), self::factor('00', 0.1)), 'el descuento 00 está repetido'],
            'descuento sin importe' => [$discount(self::factor('00', 0)), 'indicar solo factor o monto'],
            'descuento con factor y monto' => [$discount(self::factor('00', 0.1)->setMonto(1)), 'indicar solo factor o monto'],
            'descuento calculado' => [$discount(self::factor('00', 0.1)->setBase(1)), 'indicar solo factor o monto'],
            'descuento total' => [$discount(self::factor('00', 1)), 'el descuento 00 debe ser positivo y menor al importe (10)'],
            'descuento en porcentaje' => [$discount(self::factor('01', 10)), 'el descuento 01 debe ser positivo y menor'],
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
            'tasa cero' => [$line(['precioUnitario' => 1, 'porcentajeIgv' => 0]), 'porcentajeIgv debe ser mayor a 0'],
            'isc' => [$line(['precioUnitario' => 1, 'sistemaIsc' => '01', 'porcentajeIsc' => 10]), 'Línea 2: usa sistemaIsc'],
            'tasa isc' => [$line(['precioUnitario' => 1, 'porcentajeIsc' => 10]), 'Línea 2: usa porcentajeIsc'],
            'otros tributos' => [$line(['precioUnitario' => 1, 'porcentajeOtros' => 10]), 'Línea 2: usa porcentajeOtros'],
            'factor sin icbper' => [$line(['precioUnitario' => 1, 'factorIcbper' => 0.1]), 'Línea 2: tiene factorIcbper pero falta icbper'],
            'icbper' => [$line(['precioUnitario' => 1, 'cantidad' => 3, 'icbper' => 0.5]), 'cantidad por factorIcbper (1.5)'],
        ];
    }
}
