<?php

declare(strict_types=1);

namespace Tests\Greenter\Totals;

use DateTime;
use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Totals\TotalsCalculator;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\SharedStore;
use Tests\Greenter\Cpe\CpeTestTrait;

/**
 * SUNAT acepta los importes calculados.
 *
 * @group integration
 */
class TotalsBetaTest extends TestCase
{
    use CpeTestTrait;
    use TotalsTestTrait;

    /**
     * @dataProvider linesProvider
     *
     * @param SaleDetail[] $lines
     */
    public function testInvoice(array $lines): void
    {
        $this->assertAccepted($this->complete(new Invoice(), $lines)
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado()));
    }

    public function linesProvider(): array
    {
        return [
            'precio' => [[self::price(9.99, '10', 3)]],
            '400 líneas' => [array_map(static fn (): SaleDetail => self::price(1.99), range(1, 400))],
            'azar con precio' => [self::randomLines(1, 200, 'precioUnitario')],
            'azar con valor' => [self::randomLines(2, 200, 'valorUnitario')],
            'importes mínimos' => [array_map(static fn (): SaleDetail => self::price(0.01), range(1, 60))],
            'gratuitas' => [[self::price(118), self::free(10, '11', 2), self::free(5, '21'), self::free(5, '31')]],
            'solo gratuita' => [[self::free(10, '11')]],
            'ajustes con precio' => [self::randomLines(4, 200, 'precioUnitario', true)],
            'ajustes con valor' => [self::randomLines(5, 200, 'valorUnitario', true)],
            'descuento de importes mínimos' => [array_map(
                static fn (): SaleDetail => self::line(['precioUnitario' => 0.02, 'descuentos' => [self::factor('00', 0.1)]]),
                range(1, 60)
            )],
            'cuatro ajustes en la línea' => [[self::line([
                'precioUnitario' => 1180,
                'cantidad' => 3,
                'icbper' => 1.5,
                'descuentos' => [self::factor('00', 1 / 3), self::monto('01', 50)],
                'cargos' => [self::monto('47', 77.77), self::factor('48', 0.07)],
            ])]],
            'isc al valor' => [self::randomLines(9, 200, 'precioUnitario', true, true)],
            'isc al valor, sin IGV' => [self::randomLines(10, 200, 'valorUnitario', true, true)],
            'isc fijo' => [[
                self::line(['precioUnitario' => 6.5, 'cantidad' => 24, 'sistemaIsc' => '02', 'isc' => 35.77]),
                self::line(['valorUnitario' => 3.99, 'cantidad' => 7, 'sistemaIsc' => '02', 'isc' => 15.75]),
            ]],
            'isc por precio al público' => [[
                self::line(['precioUnitario' => 59.9, 'cantidad' => 3, 'sistemaIsc' => '03', 'porcentajeIsc' => 30, 'baseIsc' => 180]),
            ]],
            'otros tributos' => [[
                self::line(['precioUnitario' => 59.9, 'cantidad' => 3, 'porcentajeOtros' => 1.75]),
                self::line(['precioUnitario' => 700, 'otrosTributos' => 12.34, 'sistemaIsc' => '01', 'porcentajeIsc' => 10]),
                self::line(['valorUnitario' => 33.33, 'afectacionIgv' => '20', 'porcentajeOtros' => 5]),
                self::line(['valorUnitario' => 33.33, 'afectacionIgv' => '30', 'otrosTributos' => 5]),
            ]],
            'icbper' => [[self::line(['precioUnitario' => 0.2, 'cantidad' => 3, 'icbper' => 1.5])]],
        ];
    }

    public function testGlobalAdjustments(): void
    {
        $lines = [...self::randomLines(6, 100, 'precioUnitario', true), self::line([
            'precioUnitario' => 500,
            'descuentos' => [self::monto('01', 50)],
        ])];

        $this->assertAccepted($this->complete(new Invoice(), $lines)
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado())
            ->setDescuentos([self::factor('02', 0.15), self::monto('03', 100)])
            ->setCargos([self::factor('49', 0.05), self::factor('46', 0.1), self::monto('45', 2), self::monto('50', 30)]));
    }

    /**
     * @dataProvider prepaymentProvider
     *
     * @param SaleDetail[] $lines
     */
    public function testPrepayments(array $lines, float $prepaid, array $discounts = []): void
    {
        $this->assertAccepted($this->complete(new Invoice(), $lines)
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado())
            ->setAnticipos([self::prepayment($prepaid), self::prepayment(100, 'F001-22')])
            ->setDescuentos($discounts));
    }

    public function prepaymentProvider(): array
    {
        return [
            'gravada' => [[self::price(1999.99)], 333.33],
            'todo pagado' => [[self::price(1999.99)], 1899.99],
            'exonerada' => [[self::price(500, '20')], 150],
            'inafecta' => [[self::price(500, '30')], 150],
            'con isc' => [[self::line(['precioUnitario' => 1999.99, 'sistemaIsc' => '01', 'porcentajeIsc' => 10])], 333.33],
            'mixto con descuento' => [
                [self::price(1999.99), self::price(500, '20')],
                333.33,
                [self::monto('04', 400), self::monto('05', 33.33), self::factor('02', 0.1), self::monto('03', 20)],
            ],
        ];
    }

    public function testIvap(): void
    {
        $this->assertAccepted($this->complete(new Invoice(), [self::price(104, '17'), self::free(10, '17')])
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado())
            ->setLeyendas([(new Legend())->setCodigo('2007')->setValor('OPERACIÓN SUJETA AL IVAP')]));
    }

    public function testExport(): void
    {
        $invoice = $this->complete(new Invoice(), [self::price(50, '40'), self::free(10, '40')])
            ->setAnticipos([self::prepayment(20)])
            ->setTipoOperacion('0200')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado());
        $invoice->getCliente()->setTipoDoc('0')->setNumDoc('US123');

        $this->assertAccepted($invoice);
    }

    public function testRounding(): void
    {
        $this->assertAccepted($this->complete(new Invoice(), [self::price(100.07)])
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado()), new TotalsCalculator(roundTo: 0.10));
    }

    public function testNote(): void
    {
        $note = (new Note())
            ->setCodMotivo('01')
            ->setMotivo('ANULACION')
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-1'));
        $lines = [...self::randomLines(3, 100, 'precioUnitario', true, true), self::free(10, '11'), self::line(['precioUnitario' => 50, 'porcentajeOtros' => 2])];

        $this->assertAccepted($this->complete($note, $lines)->setTipoDoc('07')->setOtrosCargos(150), new TotalsCalculator(roundTo: 0.10));
    }

    /**
     * @template T of Invoice|Note
     *
     * @param T            $document
     * @param SaleDetail[] $lines
     *
     * @return T
     */
    private function complete(Invoice|Note $document, array $lines): Invoice|Note
    {
        $shared = new SharedStore();
        $document
            ->setSerie('F001')
            ->setCorrelativo((string)random_int(1, 99999999))
            ->setFechaEmision(new DateTime())
            ->setMoneda('PEN')
            ->setEmisor($shared->getCompany())
            ->setCliente($shared->getClient())
            ->setItems($lines);

        return $document;
    }

    private function assertAccepted(Invoice|Note $document, TotalsCalculator $calculator = new TotalsCalculator()): void
    {
        $sunat = Sunat::beta(
            Certificate::fromPem(self::pem()),
            new ClaveSol('20123456789', 'MODDATOS', 'moddatos')
        );

        $result = $sunat->send($calculator->calculate($document));

        $this->assertSame(Status::Accepted, $result->status, $result->error?->code.' '.$result->error?->message);
        $this->assertSame([], $result->observations);
    }
}
