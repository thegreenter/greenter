<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Contrato;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Note;
use Greenter\Xml\Builder\NoteBuilder;
use Greenter\XmlParser\NoteParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\NoteStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Notas de crédito y débito UBL 2.1: XML generado por greenter/xml => modelo => el mismo XML.
 */
class NoteParserTest extends TestCase
{
    /**
     * @dataProvider noteProvider
     */
    public function testRoundTrip(callable $customize): void
    {
        $note = $this->createNote();
        $customize($note);
        $xml = $this->build($note);

        /** @var Note $parsed */
        $parsed = (new NoteParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    public function noteProvider(): array
    {
        return [
            'nota de crédito' => [function (Note $note) {
            }],
            'nota de crédito al crédito con cuotas' => [function (Note $note) {
                $note->setCodMotivo('13')
                    ->setFormaPago(new FormaPagoCredito(236))
                    ->setCuotas([
                        (new Cuota())->setMonto(100)->setFechaPago(new DateTime('2026-12-30')),
                        (new Cuota())->setMonto(136)->setMoneda('PEN')->setFechaPago(new DateTime('2027-01-30')),
                    ]);
            }],
            'contrato, participantes y redondeo' => [function (Note $note) {
                $note->setContrato((new Contrato())->setNumero('CCE-2026-014')->setTipo('1')->setPorcentaje(35.5))
                    ->setParticipantes([(new Client())->setTipoDoc('6')->setNumDoc('20601234567')->setRazonSocial('CONSTRUCTORA ANDINA S.A.C.')])
                    ->setRedondeo(0.04)
                    ->setOtrosCargos(0);
            }],
            'nota de débito con detracción' => [function (Note $note) {
                $note->setTipoDoc('08')
                    ->setCodMotivo('02')
                    ->setFormaPago(null)
                    ->setDetraccion($this->createDetraccion());
            }],
            'nota de débito sin valor de venta' => [function (Note $note) {
                $note->setTipoDoc('08')
                    ->setValorVenta(null)
                    ->setPrecioVenta(null);
            }],
        ];
    }

    public function testCreditNoteFields(): void
    {
        /** @var Note $parsed */
        $parsed = (new NoteParser())->parse($this->build($this->createNote()));

        $this->assertSame(['07', 'FF01', '123', 'PEN'], [$parsed->getTipoDoc(), $parsed->getSerie(), $parsed->getCorrelativo(),
            $parsed->getMoneda()]);
        $this->assertSame(['01', 'F001-111', '07', 'DEVOLUCION POR ITEM'], [$parsed->getDocAfectado()->getTipo(),
            $parsed->getDocAfectado()->getNumero(), $parsed->getCodMotivo(), $parsed->getMotivo()]);
        $this->assertSame([200.0, 36.0, 236.0], [$parsed->getTotalGravadas(), $parsed->getIgv(), $parsed->getTotal()]);
        $this->assertSame('20123456789', $parsed->getEmisor()->getRuc());
        $this->assertSame([['09', 'T001-213']], array_map(fn ($doc) => [$doc->getTipo(), $doc->getNumero()], $parsed->getGuias()));
        $this->assertSame([2.0, 'NIU', 'PROD 1'], [$parsed->getItems()[0]->getCantidad(), $parsed->getItems()[0]->getUnidad(),
            $parsed->getItems()[0]->getDescripcion()]);
        $this->assertSame('1000', $parsed->getLeyendas()[0]->getCodigo());
    }

    public function testDebitNoteFields(): void
    {
        $note = $this->createNote();
        $note->setTipoDoc('08')
            ->setDetraccion($this->createDetraccion());

        /** @var Note $parsed */
        $parsed = (new NoteParser())->parse($this->build($note));

        $this->assertSame('08', $parsed->getTipoDoc());
        $this->assertSame([200.0, 236.0, 236.0], [$parsed->getValorVenta(), $parsed->getPrecioVenta(), $parsed->getTotal()]);
        $this->assertSame(['001', '0004-3342343243', '014', 4.0, 37.76], [$parsed->getDetraccion()->getMedioPago(),
            $parsed->getDetraccion()->getCuenta(), $parsed->getDetraccion()->getCodBien(),
            $parsed->getDetraccion()->getPorcentaje(), $parsed->getDetraccion()->getMonto()]);
        $this->assertSame(2.0, $parsed->getItems()[0]->getCantidad());
    }

    /**
     * Sin cac:BillingReference ni cbc:ReferenceID no hay documento afectado; con solo cbc:ReferenceID se toma el número.
     */
    public function testDocAfectadoOpcional(): void
    {
        $xml = preg_replace('#<cac:BillingReference>.*?</cac:BillingReference>#s', '', $this->build($this->createNote()));

        /** @var Note $parsed */
        $parsed = (new NoteParser())->parse($xml);
        $this->assertSame([null, 'F001-111'], [$parsed->getDocAfectado()->getTipo(), $parsed->getDocAfectado()->getNumero()]);

        /** @var Note $parsed */
        $parsed = (new NoteParser())->parse(preg_replace('#<cbc:ReferenceID>.*?</cbc:ReferenceID>#s', '', $xml));
        $this->assertNull($parsed->getDocAfectado());
    }

    /**
     * Solo se soporta UBL 2.1.
     *
     * @dataProvider unsupportedProvider
     */
    public function testUnsupported(string $xml, string $message): void
    {
        $this->expectException(XmlParserException::class);
        $this->expectExceptionMessage($message);

        (new NoteParser())->parse($xml);
    }

    public function unsupportedProvider(): array
    {
        $xml = $this->build($this->createNote());

        return [
            'UBL 2.0' => [str_replace('<cbc:UBLVersionID>2.1<', '<cbc:UBLVersionID>2.0<', $xml), 'Versión UBL no soportada (2.0)'],
            'otro comprobante' => ['<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>', 'CreditNote o DebitNote'],
        ];
    }

    private function createDetraccion(): Detraction
    {
        return (new Detraction())
            ->setMedioPago('001')
            ->setCuenta('0004-3342343243')
            ->setCodBien('014')
            ->setPorcentaje(4)
            ->setMonto(37.76);
    }

    private function createNote(): Note
    {
        /** @var Note $note */
        $note = (new GeneratorFactory())->create(NoteStore::class)->create();

        return $note;
    }

    private function build(Note $note): string
    {
        return (new NoteBuilder(['cache' => false, 'strict_variables' => true]))->build($note);
    }
}
