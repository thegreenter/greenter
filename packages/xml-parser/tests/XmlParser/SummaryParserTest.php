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
                    ->setDetails(array_merge($summary->getDetails(), [
                        $this->createIvapDetail(),
                        (new SummaryDetail())->setTipoDoc('03')->setSerieNro('B001-5')->setEstado('1')
                            ->setClienteTipo('1')->setClienteNro('48285071')->setClienteNombre('NIPAO GUVI & HNOS')
                            ->setTotal(0)->setMtoOperGravadas(0)->setMtoIGV(0)->setPorcentajeIgv(18)
                            ->setGratuitas((new SummaryGratuitas())->setMtoGravadas(50)->setMtoExoneradas(10)
                                ->setMtoInafectas(5)->setMtoExportacion(3)->setMtoIgv(9)),
                        (new SummaryDetail())->setTipoDoc('03')->setSerieNro('B001-6')->setEstado('3')->setTotal(40)
                            ->setMtoOperGratuitas(12)->setMtoOtrosTributos(1.5)->setMtoIGV(6.2),
                    ]));
            }],
        ];
    }

    public function testFields(): void
    {
        $summary = $this->create(SummaryStore::class);
        $summary->setFecResumen(new DateTime('2026-12-02 23:30:00', new DateTimeZone('America/Lima')))
            ->setFecGeneracion(new DateTime('2026-12-01 23:30:00', new DateTimeZone('America/Lima')))
            ->setMoneda('USD')
            ->setDetails([$summary->getDetails()[0], $summary->getDetails()[1], $summary->getDetails()[2], $this->createIvapDetail()]);
        $summary->getDetails()[0]->setClienteNombre('CLIENTE');

        /** @var Summary $parsed */
        $parsed = (new SummaryParser())->parse($this->build($summary));

        // greenter/xml escribe las fechas en la hora de Perú; el parser las lee en esa misma zona.
        $this->assertSame('RC-20261202-'.$summary->getCorrelativo(), $parsed->getXmlId());
        $this->assertSame('2026-12-01', $parsed->getFecGeneracion()->format('Y-m-d'));
        $this->assertSame(['USD', '20123456789', 'GREENTER S.A.C.'], [$parsed->getMoneda(), $parsed->getCompany()->getRuc(),
            $parsed->getCompany()->getRazonSocial()]);

        [$boleta, $nota, $percepcion, $ivap] = $parsed->getDetails();
        $this->assertSame(['03', 'B001-1', '3', '1', '00000000', 'CLIENTE'], [$boleta->getTipoDoc(), $boleta->getSerieNro(),
            $boleta->getEstado(), $boleta->getClienteTipo(), $boleta->getClienteNro(), $boleta->getClienteNombre()]);
        $this->assertSame([100.0, 20.56, 50.0, 24.4, 10.0, 21.0, 3.6, 18.0], [$boleta->getTotal(), $boleta->getMtoOperGravadas(),
            $boleta->getMtoOperExoneradas(), $boleta->getMtoOperInafectas(), $boleta->getMtoOperExportacion(),
            $boleta->getMtoOtrosCargos(), $boleta->getMtoIGV(), $boleta->getPorcentajeIgv()]);

        $this->assertSame(['03', '0001-122'], [$nota->getDocReferencia()->getTipoDoc(), $nota->getDocReferencia()->getNroDoc()]);
        $this->assertSame([10.0, 2.8], [$nota->getGratuitas()->getMtoGravadas(), $nota->getMtoISC()]);
        $this->assertNull($boleta->getGratuitas());

        $perc = $percepcion->getPercepcion();
        $this->assertSame(['01', 2.0, 100.0, 2.0, 102.0], [$perc->getCodReg(), $perc->getTasa(), $perc->getMtoBase(),
            $perc->getMto(), $perc->getMtoTotal()]);

        $this->assertSame([4.0, null], [$ivap->getMtoIvap(), $ivap->getMtoIGV()]);
    }

    public function testIcbper(): void
    {
        /** @var Summary $parsed */
        $parsed = (new SummaryParser())->parse($this->build($this->create(SummaryIcbperStore::class)));

        $this->assertSame([0.1, 1.8], [$parsed->getDetails()[0]->getMtoIcbper(), $parsed->getDetails()[0]->getMtoIGV()]);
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
        $this->assertNotNull($obj->getCompany());
        $this->assertGreaterThan(0, count($obj->getDetails()));

        foreach ($obj->getDetails() as $detail) {
            $this->assertContains($detail->getTipoDoc(), ['03', '07', '08']);
            $this->assertContains($detail->getEstado(), ['1', '2', '3']);
            $this->assertMatchesRegularExpression('/^B\d{3}-\d{1,8}$/', $detail->getSerieNro());
            $this->assertIsFloat($detail->getTotal());
            if ($detail->getDocReferencia()) {
                $ref = $detail->getDocReferencia();
                $this->assertNotEmpty($ref->getNroDoc());
                $this->assertContains($ref->getTipoDoc(), ['03', '12']);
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
        $percepciones = array_values(array_filter(array_map(fn (SummaryDetail $det) => $det->getPercepcion(), $obj->getDetails())));

        $this->assertNotEmpty($percepciones);
        foreach ($percepciones as $perc) {
            $this->assertGreaterThan(0, $perc->getMto());
            $this->assertGreaterThan(0, $perc->getMtoBase());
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
            ->setSerieNro('B001-3')
            ->setEstado('1')
            ->setClienteTipo('1')
            ->setClienteNro('00000000')
            ->setTotal(104)
            ->setMtoOperGravadas(100)
            ->setMtoIvap(4);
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
