<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Company\Address;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Xml\Builder\PerceptionBuilder;
use Greenter\XmlParser\PerceptionParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\PerceptionStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Comprobante de percepción: XML generado por greenter/xml => modelo => el mismo XML, y XML reales.
 */
class PerceptionParserTest extends TestCase
{
    /**
     * @dataProvider perceptionProvider
     */
    public function testRoundTrip(callable $customize): void
    {
        $perception = $this->createPerception();
        $customize($perception);
        $xml = $this->build($perception);

        /** @var Perception $parsed */
        $parsed = (new PerceptionParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    public function perceptionProvider(): array
    {
        return [
            'percepción' => [function (Perception $perception) {
            }],
            'indicador excepcional, direcciones, redondeo y nota de crédito' => [function (Perception $perception) {
                $this->customize($perception);
            }],
        ];
    }

    public function testFields(): void
    {
        $perception = $this->createPerception();
        $this->customize($perception);

        /** @var Perception $parsed */
        $parsed = (new PerceptionParser())->parse($this->build($perception));

        $this->assertSame(['P001', '123', '01', '01', 2.0, 10.0, 210.0, -0.03], [$parsed->getSerie(), $parsed->getCorrelativo(),
            $parsed->getIndExcepcional(), $parsed->getRegimen(), $parsed->getTasa(), $parsed->getImpPercibido(),
            $parsed->getImpCobrado(), $parsed->getRedondeo()]);
        $this->assertSame('2026-12-02 23:45:10 America/Lima', $parsed->getFechaEmision()->format('Y-m-d H:i:s e'));
        $this->assertSame(['CUSCO', 'CUSCO REGIÓN', 'WANCHAQ'], [$parsed->getProveedor()->getAddress()->getProvincia(),
            $parsed->getProveedor()->getAddress()->getDepartamento(), $parsed->getProveedor()->getAddress()->getUrbanizacion()]);

        $detail = $parsed->getDetails()[0];
        $this->assertSame([200.0, 10.0, 210.0, 1, 100.0], [$detail->getImpTotal(), $detail->getImpPercibido(), $detail->getImpCobrar(),
            $detail->getCobros()[0]->getNumero(), $detail->getCobros()[0]->getImporte()]);

        // Sin sac:SUNATPerceptionInformation los datos de la percepción quedan en null.
        $nota = $parsed->getDetails()[2];
        $this->assertSame(['07', 'FC01-1'], [$nota->getTipoDoc(), $nota->getNumDoc()]);
        $this->assertNull($nota->getImpPercibido());
        $this->assertNull($nota->getImpCobrar());
        $this->assertNull($nota->getFechaPercepcion());
        $this->assertNull($nota->getCobros());
    }

    /**
     * @dataProvider providerDocs
     */
    public function testParseDoc(string $filename): void
    {
        /** @var Perception $obj */
        $obj = (new PerceptionParser())->parse(file_get_contents($filename));

        $this->assertMatchesRegularExpression('/^[P][0-9A-Z]{3}$/', $obj->getSerie());
        $this->assertMatchesRegularExpression('/^\d+$/', $obj->getCorrelativo());
        $this->assertNotNull($obj->getCompany());
        $this->assertNotNull($obj->getProveedor());
        $this->assertGreaterThan(0, count($obj->getDetails()));

        foreach ($obj->getDetails() as $detail) {
            $this->assertNotEmpty($detail->getTipoDoc());
            $this->assertNotEmpty($detail->getNumDoc());
            $this->assertNotNull($detail->getFechaEmision());
            $this->assertGreaterThan(0, count($detail->getCobros()));
            foreach ($detail->getCobros() as $cobro) {
                $this->assertGreaterThan(0, $cobro->getNumero());
                $this->assertNotNull($cobro->getFecha());
            }
            $this->assertIsFloat($detail->getImpTotal());
            $this->assertIsFloat($detail->getImpPercibido());
            $this->assertIsFloat($detail->getImpCobrar());
        }
    }

    public function testParseIndExcepcional(): void
    {
        $this->assertSame('01', $this->parseResource('20000000001-40-P001-2.xml')->getIndExcepcional());
        $this->assertNull($this->parseResource('20000000001-40-P001-1.xml')->getIndExcepcional());
    }

    public function testNotPerception(): void
    {
        $this->expectException(XmlParserException::class);

        (new PerceptionParser())->parse('<Retention xmlns="urn:sunat:names:specification:ubl:peru:schema:xsd:Retention-1"/>');
    }

    public function providerDocs(): array
    {
        return array_map(fn ($file) => [$file], glob(__DIR__.'/../Resources/perception/*.xml'));
    }

    private function customize(Perception $perception): void
    {
        $lima = new DateTimeZone('America/Lima');
        $perception->setFechaEmision(new DateTime('2026-12-02 23:45:10', $lima))
            ->setIndExcepcional('01')
            ->setRedondeo(-0.03);
        $perception->getProveedor()->setNombreComercial('EMPRESA UNO')
            ->setAddress((new Address())->setUbigueo('080101')->setDireccion('AV. EL SOL 100')->setUrbanizacion('WANCHAQ')
                ->setProvincia('CUSCO')->setDepartamento('CUSCO REGIÓN')->setDistrito('CUSCO'));
        $perception->setDetails(array_merge($perception->getDetails(), [(new PerceptionDetail())
            ->setTipoDoc('07')
            ->setNumDoc('FC01-1')
            ->setFechaEmision(new DateTime('2026-11-29', $lima))
            ->setMoneda('PEN')
            ->setImpTotal(-50)]));
    }

    private function parseResource(string $filename): Perception
    {
        /** @var Perception $obj */
        $obj = (new PerceptionParser())->parse(file_get_contents(__DIR__.'/../Resources/perception/'.$filename));

        return $obj;
    }

    private function createPerception(): Perception
    {
        /** @var Perception $perception */
        $perception = (new GeneratorFactory())->create(PerceptionStore::class)->create();

        return $perception;
    }

    private function build(Perception $perception): string
    {
        return (string)(new PerceptionBuilder(['cache' => false, 'strict_variables' => true]))->build($perception);
    }
}
