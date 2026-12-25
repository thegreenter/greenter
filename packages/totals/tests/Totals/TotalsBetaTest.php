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
            'descuentos con precio' => [self::randomLines(4, 200, 'precioUnitario', true)],
            'descuentos con valor' => [self::randomLines(5, 200, 'valorUnitario', true)],
            'descuento de importes mínimos' => [array_map(
                static fn (): SaleDetail => self::line(['precioUnitario' => 0.02, 'descuentos' => [self::factor('00', 0.1)]]),
                range(1, 60)
            )],
            'descuentos 00 y 01' => [[self::line([
                'precioUnitario' => 1180,
                'cantidad' => 3,
                'icbper' => 1.5,
                'descuentos' => [self::factor('00', 1 / 3), self::monto('01', 50)],
            ])]],
            'icbper' => [[self::line(['precioUnitario' => 0.2, 'cantidad' => 3, 'icbper' => 1.5])]],
        ];
    }

    public function testGlobalDiscounts(): void
    {
        $lines = [...self::randomLines(6, 100, 'precioUnitario', true), self::line([
            'precioUnitario' => 500,
            'descuentos' => [self::monto('01', 50)],
        ])];

        $this->assertAccepted($this->complete(new Invoice(), $lines)
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado())
            ->setDescuentos([self::factor('02', 0.15), self::monto('03', 100)]));
    }

    public function testIvap(): void
    {
        $this->assertAccepted($this->complete(new Invoice(), [self::price(104, '17')])
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado())
            ->setLeyendas([(new Legend())->setCodigo('2007')->setValor('OPERACIÓN SUJETA AL IVAP')]));
    }

    public function testExport(): void
    {
        $invoice = $this->complete(new Invoice(), [self::price(50, '40'), self::free(10, '40')])
            ->setTipoOperacion('0200')
            ->setTipoDoc('01')
            ->setFormaPago(new FormaPagoContado());
        $invoice->getCliente()->setTipoDoc('0')->setNumDoc('US123');

        $this->assertAccepted($invoice);
    }

    public function testNote(): void
    {
        $note = (new Note())
            ->setCodMotivo('01')
            ->setMotivo('ANULACION')
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-1'));
        $lines = [...self::randomLines(3, 100, 'precioUnitario', true), self::free(10, '11')];

        $this->assertAccepted($this->complete($note, $lines)->setTipoDoc('07'));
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

    private function assertAccepted(Invoice|Note $document): void
    {
        $sunat = Sunat::beta(
            Certificate::fromPem(self::pem()),
            new ClaveSol('20123456789', 'MODDATOS', 'moddatos')
        );

        $result = $sunat->send((new TotalsCalculator())->calculate($document));

        $this->assertSame(Status::Accepted, $result->status, $result->error?->code.' '.$result->error?->message);
        $this->assertSame([], $result->observations);
    }
}
