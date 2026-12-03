<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\Voided;
use Greenter\Xml\Builder\VoidedBuilder;
use Greenter\XmlParser\VoidedParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\ReversionStore;
use Tests\Fixtures\Generator\VoidedStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Comunicación de baja y resumen de reversiones: XML generado por greenter/xml => modelo => el mismo XML, y XML reales.
 */
class VoidedParserTest extends TestCase
{
    /**
     * @dataProvider storeProvider
     */
    public function testRoundTrip(string $store, string $class): void
    {
        $voided = $this->create($store);
        $xml = $this->build($voided);

        $parsed = (new VoidedParser())->parse($xml);

        $this->assertInstanceOf($class, $parsed);
        $this->assertSame($xml, $this->build($parsed));
    }

    public function storeProvider(): array
    {
        return [
            'baja' => [VoidedStore::class, Voided::class],
            'reversión' => [ReversionStore::class, Reversion::class],
        ];
    }

    public function testFields(): void
    {
        $voided = $this->create(VoidedStore::class);
        // 23:30 en Lima ya es el día siguiente en UTC: el parser debe conservar la fecha de Perú.
        $voided->setFecComunicacion(new DateTime('2026-12-02 23:30:00', new DateTimeZone('America/Lima')))
            ->setFecGeneracion(new DateTime('2026-12-01 23:30:00', new DateTimeZone('America/Lima')));

        /** @var Voided $parsed */
        $parsed = (new VoidedParser())->parse($this->build($voided));

        $this->assertNotInstanceOf(Reversion::class, $parsed);
        $this->assertSame('RA-20261202-00111', $parsed->getXmlId());
        $this->assertSame('2026-12-01', $parsed->getFecGeneracion()->format('Y-m-d'));
        $this->assertSame(['20123456789', 'GREENTER S.A.C.'], [$parsed->getCompany()->getRuc(), $parsed->getCompany()->getRazonSocial()]);
        $detail = $parsed->getDetails()[0];
        $this->assertSame(['01', 'F001', '02132132', 'ERROR DE SISTEMÁ'], [$detail->getTipoDoc(), $detail->getSerie(),
            $detail->getCorrelativo(), $detail->getDesMotivoBaja()]);
    }

    /**
     * @dataProvider providerDocs
     */
    public function testParseDoc(string $filename): void
    {
        $xml = file_get_contents($filename);
        /** @var Voided $doc */
        $doc = (new VoidedParser())->parse($xml);

        $this->assertLessThanOrEqual(5, strlen($doc->getCorrelativo()));
        $this->assertStringContainsString('<cbc:ID>'.$doc->getXmlId().'</cbc:ID>', $xml);
        $this->assertNotNull($doc->getFecGeneracion());
        $this->assertGreaterThanOrEqual(1, count($doc->getDetails()));
    }

    public function testParseDocReversion(): void
    {
        $doc = (new VoidedParser())->parse(file_get_contents(__DIR__.'/../Resources/bajas/20480072872-RR-20171002-00001.xml'));

        $this->assertInstanceOf(Reversion::class, $doc);
    }

    public function testParseDocBaja(): void
    {
        $doc = (new VoidedParser())->parse(file_get_contents(__DIR__.'/../Resources/bajas/20338570041-RA-20170628-0008.xml'));

        $this->assertInstanceOf(Voided::class, $doc);
        $this->assertNotInstanceOf(Reversion::class, $doc);
    }

    public function testNotVoided(): void
    {
        $this->expectException(XmlParserException::class);

        (new VoidedParser())->parse('<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>');
    }

    public function providerDocs(): array
    {
        return array_map(fn ($file) => [$file], glob(__DIR__.'/../Resources/bajas/*.xml'));
    }

    private function create(string $store): Voided
    {
        /** @var Voided $voided */
        $voided = (new GeneratorFactory())->create($store)->create();

        return $voided;
    }

    private function build(Voided $voided): string
    {
        return (string)(new VoidedBuilder(['cache' => false, 'strict_variables' => true]))->build($voided);
    }
}
