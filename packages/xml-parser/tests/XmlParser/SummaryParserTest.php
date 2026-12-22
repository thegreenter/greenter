<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryGratuitas;
use Greenter\Xml\Builder\SummaryBuilder;
use Greenter\XmlParser\SummaryParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\SummaryIcbperStore;
use Tests\Fixtures\Generator\SummaryStore;
use Tests\Fixtures\GeneratorFactory;
use Greenter\Model\Client\Client;

/**
 * Resumen diario: XML generado por greenter/xml => modelo => el mismo XML, y XML reales de resumen.
 */
class SummaryParserTest extends TestCase
{
    /**
     * @dataProvider roundTripProvider
     */
    public function testRoundTrip(string $store, callable $customize): void
    {
        $summary = $this->create($store);
        $customize($summary);
        $xml = $this->build($summary);

        /** @var Summary $parsed */
        $parsed = (new SummaryParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    public function roundTripProvider(): array
    {
        return [
            'resumen' => [SummaryStore::class, function (Summary $summary) {
            }],
            'icbper' => [SummaryIcbperStore::class, function (Summary $summary) {
            }],
            'ivap, gratuitas por tipo, adquirente y dólares' => [SummaryStore::class, function (Summary $summary) {
                $summary->setMoneda('USD')
                    ->setItems(array_merge($summary->getItems(), [
                        $this->createIvapDetail(),
                        (new SummaryDetail())->setTipoDoc('03')->setNumero('B001-5')->setOperacion('1')
                            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('48285071')->setRazonSocial('NIPAO GUVI & HNOS'))
                            ->setTotal(0)->setTotalGravadas(0)->setIgv(0)->setPorcentajeIgv(18)
                            ->setGratuitas((new SummaryGratuitas())->setGravadas(50)->setExoneradas(10)
                                ->setInafectas(5)->setExportacion(3)->setIgv(9)),
                        (new SummaryDetail())->setTipoDoc('03')->setNumero('B001-6')->setOperacion('3')->setTotal(40)
                            ->setTotalGratuitas(12)->setOtrosTributos(1.5)->setIgv(6.2),
                    ]));
            }],
        ];
    }

    public function testFields(): void
    {
        $summary = $this->create(SummaryStore::class);
        $summary->setFechaEmision(new DateTime('2026-12-02 23:30:00', new DateTimeZone('America/Lima')))
            ->setFechaDocumentos(new DateTime('2026-12-01 23:30:00', new DateTimeZone('America/Lima')))
            ->setMoneda('USD')
            ->setItems([$summary->getItems()[0], $summary->getItems()[1], $summary->getItems()[2], $this->createIvapDetail()]);
        $summary->getItems()[0]->getCliente()->setRazonSocial('CLIENTE');

        /** @var Summary $parsed */
        $parsed = (new SummaryParser())->parse($this->build($summary));

        // greenter/xml escribe las fechas en la hora de Perú; el parser las lee en esa misma zona.
        $this->assertSame('RC-20261202-'.$summary->getCorrelativo(), $parsed->getXmlId());
        $this->assertSame('2026-12-01', $parsed->getFechaDocumentos()->format('Y-m-d'));
        $this->assertSame(['USD', '20123456789', 'GREENTER S.A.C.'], [$parsed->getMoneda(), $parsed->getEmisor()->getRuc(),
            $parsed->getEmisor()->getRazonSocial()]);

        [$boleta, $nota, $percepcion, $ivap] = $parsed->getItems();
        $this->assertSame(['03', 'B001-1', '3', '1', '00000000', 'CLIENTE'], [$boleta->getTipoDoc(), $boleta->getNumero(),
            $boleta->getOperacion(), $boleta->getCliente()->getTipoDoc(), $boleta->getCliente()->getNumDoc(), $boleta->getCliente()->getRazonSocial()]);
        $this->assertSame([100.0, 20.56, 50.0, 24.4, 10.0, 21.0, 3.6, 18.0], [$boleta->getTotal(), $boleta->getTotalGravadas(),
            $boleta->getTotalExoneradas(), $boleta->getTotalInafectas(), $boleta->getTotalExportacion(),
            $boleta->getOtrosCargos(), $boleta->getIgv(), $boleta->getPorcentajeIgv()]);

        $this->assertSame(['03', '0001-122'], [$nota->getDocAfectado()->getTipo(), $nota->getDocAfectado()->getNumero()]);
        $this->assertSame([10.0, 2.8], [$nota->getGratuitas()->getGravadas(), $nota->getIsc()]);
        $this->assertNull($boleta->getGratuitas());

        $perc = $percepcion->getPercepcion();
        $this->assertSame(['01', 2.0, 100.0, 2.0, 102.0], [$perc->getRegimen(), $perc->getTasa(), $perc->getBase(),
            $perc->getMonto(), $perc->getTotal()]);

        $this->assertSame([4.0, null], [$ivap->getIvap(), $ivap->getIgv()]);
    }

    public function testIcbper(): void
    {
        /** @var Summary $parsed */
        $parsed = (new SummaryParser())->parse($this->build($this->create(SummaryIcbperStore::class)));

        $this->assertSame([0.1, 1.8], [$parsed->getItems()[0]->getIcbper(), $parsed->getItems()[0]->getIgv()]);
    }

    /**
     * @dataProvider providerDocs
     */
    public function testParseDoc(string $filename): void
    {
        $xml = file_get_contents($filename);
        /** @var Summary $obj */
        $obj = (new SummaryParser())->parse($xml);

        $this->assertStringContainsString('RC', $obj->getName());
        $this->assertMatchesRegularExpression('/^\d+$/', $obj->getCorrelativo());
        // La fecha del resumen se lee en la hora de Perú: el ID generado es el del XML.
        $this->assertStringContainsString('<cbc:ID>'.$obj->getXmlId().'</cbc:ID>', $xml);
        $this->assertNotNull($obj->getEmisor());
        $this->assertGreaterThan(0, count($obj->getItems()));

        foreach ($obj->getItems() as $detail) {
            $this->assertContains($detail->getTipoDoc(), ['03', '07', '08']);
            $this->assertContains($detail->getOperacion(), ['1', '2', '3']);
            $this->assertMatchesRegularExpression('/^B\d{3}-\d{1,8}$/', $detail->getNumero());
            $this->assertIsFloat($detail->getTotal());
            if ($detail->getDocAfectado()) {
                $ref = $detail->getDocAfectado();
                $this->assertNotEmpty($ref->getNumero());
                $this->assertContains($ref->getTipo(), ['03', '12']);
            }
        }
    }

    /**
     * Percepción del resumen: cbc:TotalInvoiceAmount y cbc:TaxableAmount (antes se leían con el prefijo sac y
     * quedaban en 0).
     */
    public function testParsePerceptionFromFile(): void
    {
        /** @var Summary $obj */
        $obj = (new SummaryParser())->parse(file_get_contents(__DIR__.'/../Resources/resumen/20123456789-RC-20201007-001.xml'));
        $percepciones = array_values(array_filter(array_map(fn (SummaryDetail $det) => $det->getPercepcion(), $obj->getItems())));

        $this->assertNotEmpty($percepciones);
        foreach ($percepciones as $perc) {
            $this->assertGreaterThan(0, $perc->getMonto());
            $this->assertGreaterThan(0, $perc->getBase());
        }
    }

    public function testNotSummary(): void
    {
        $this->expectException(XmlParserException::class);

        (new SummaryParser())->parse('<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>');
    }

    public function providerDocs(): array
    {
        return array_map(fn ($file) => [$file], glob(__DIR__.'/../Resources/resumen/*.xml'));
    }

    private function createIvapDetail(): SummaryDetail
    {
        return (new SummaryDetail())
            ->setTipoDoc('03')
            ->setNumero('B001-3')
            ->setOperacion('1')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setTotal(104)
            ->setTotalGravadas(100)
            ->setIvap(4);
    }

    private function create(string $store): Summary
    {
        /** @var Summary $summary */
        $summary = (new GeneratorFactory())->create($store)->create();

        return $summary;
    }

    private function build(Summary $summary): string
    {
        return (string)(new SummaryBuilder(['cache' => false, 'strict_variables' => true]))->build($summary);
    }
}
