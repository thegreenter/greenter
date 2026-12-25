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

        $noCurrency = self::invoice([self::price(1)]);
        $noCurrency->setMoneda(null);

        return [
            'sin moneda' => [$noCurrency, 'Falta la moneda'],
            'sin líneas' => [self::invoice([]), 'no tiene líneas'],
            'ya calculado' => [self::invoice([self::price(1)])->setTotal(1), 'El documento ya tiene total'],
            'línea calculada' => [$line(['precioUnitario' => 1, 'igv' => 1]), 'Línea 2: ya tiene igv'],
            'anticipos' => [self::invoice([self::price(1)])->setTotalAnticipos(5), 'El documento usa totalAnticipos'],
            'descuento' => [$line(['precioUnitario' => 1, 'descuentos' => [new Charge()]]), 'Línea 2: usa descuentos'],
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
