<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Despatch\Autorizacion;
use Greenter\Model\Despatch\Contenedor;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\Puerto;
use Greenter\Xml\Builder\DespatchBuilder;
use Greenter\XmlParser\DespatchParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Guía de remisión 2022: XML generado por greenter/xml => modelo => el mismo XML.
 */
class DespatchParserTest extends TestCase
{
    /**
     * @dataProvider despatchProvider
     */
    public function testRoundTrip(callable $customize): void
    {
        $despatch = $this->createDespatch();
        $customize($despatch);
        $xml = $this->build($despatch);

        /** @var Despatch $parsed */
        $parsed = (new DespatchParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    public function despatchProvider(): array
    {
        return [
            'remitente' => [function (Despatch $despatch) {
            }],
            'autorizaciones, contenedores, georreferencia y GTIN' => [function (Despatch $despatch) {
                $envio = $despatch->getEnvio();
                $envio->setAutorizacionRemitente((new Autorizacion())->setNumero('AUT-REM-2026-01')->setEntidad('06'))
                    ->setContenedores([
                        (new Contenedor())->setNumero('MSKU1234567')->setPrecinto('PE45879'),
                        (new Contenedor())->setNumero('TGHU7654321'),
                    ]);
                $envio->getTransportista()->setAutorizacion((new Autorizacion())->setNumero('AUT-TRA-77')->setEntidad('10'));
                $envio->getPartida()->setLatitud(-12.04637)->setLongitud(-77.04279412);
                $envio->getLlegada()->setLatitud(-16.409047)->setLongitud(-71.537451);
                $despatch->getItems()[0]->setGtin('7750182000014');
            }],
            'transportista con puerto' => [function (Despatch $despatch) {
                $despatch->setTipoDoc('31')
                    ->setSerie('V001')
                    ->setProveedor(null)
                    ->setComprador(null)
                    ->setDocsRelacionados(null)
                    ->setObservacion(null);
                $despatch->getEnvio()
                    ->setAeropuerto(null)
                    ->setPuerto((new Puerto())->setCodigo('CLL')->setNombre('Callao'))
                    ->setFechaEntrega(new DateTime('2026-11-30'))
                    ->setIndicadores(null)
                    ->setPesoItems(null)
                    ->setSustentoPeso(null)
                    ->setBultos(null)
                    ->setMotivo(null)
                    ->setContenedores(null);
            }],
            'sin peso ni bienes' => [function (Despatch $despatch) {
                $despatch->setItems(null)->getEnvio()->setPesoTotal(null)->setUnidadPeso(null);
            }],
        ];
    }

    public function testSinPesoNiBienes(): void
    {
        $despatch = $this->createDespatch();
        $despatch->setItems(null)->getEnvio()->setPesoTotal(null)->setUnidadPeso(null);

        /** @var Despatch $parsed */
        $parsed = (new DespatchParser())->parse($this->build($despatch));

        $this->assertSame([], $parsed->getItems());
        $this->assertNull($parsed->getEnvio()->getPesoTotal());
    }

    public function testFields(): void
    {
        $despatch = $this->createDespatch();
        $despatch->setFechaEmision(new DateTime('2026-11-30 10:15:30', new DateTimeZone('America/Lima')));

        /** @var Despatch $parsed */
        $parsed = (new DespatchParser())->parse($this->build($despatch));
        $envio = $parsed->getEnvio();

        $this->assertSame(['09', 'T001', '123'], [$parsed->getTipoDoc(), $parsed->getSerie(), $parsed->getCorrelativo()]);
        // greenter/xml escribe las fechas en la hora de Perú; el parser las lee en esa misma zona.
        $this->assertSame('2026-11-30 10:15:30 America/Lima', $parsed->getFechaEmision()->format('Y-m-d H:i:s e'));
        $this->assertSame($despatch->getEmisor()->getRuc(), $parsed->getEmisor()->getRuc());
        $this->assertSame(['6', '20000000004', 'EMPRESA SAC'], [
            $parsed->getComprador()->getTipoDoc(), $parsed->getComprador()->getNumDoc(), $parsed->getComprador()->getRazonSocial(),
        ]);
        $this->assertSame(['F001-1', '01', 'Factura', '20111111110'], [
            $parsed->getDocsRelacionados()[0]->getNumero(), $parsed->getDocsRelacionados()[0]->getTipo(),
            $parsed->getDocsRelacionados()[0]->getTipoDesc(), $parsed->getDocsRelacionados()[0]->getRucEmisor(),
        ]);

        $this->assertSame(['01', '01', 'VENTA ÚX', 12.5, 'KGM', 10.23, 2], [
            $envio->getModalidad(), $envio->getCodMotivo(), $envio->getMotivo(), $envio->getPesoTotal(),
            $envio->getUnidadPeso(), $envio->getPesoItems(), $envio->getBultos(),
        ]);
        $this->assertSame(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L'], $envio->getIndicadores());
        $this->assertSame(['150101', 'AV LIMA', '00001', '20000000001'], [
            $envio->getLlegada()->getUbigeo(), $envio->getLlegada()->getDireccion(),
            $envio->getLlegada()->getCodLocal(), $envio->getLlegada()->getRuc(),
        ]);
        $this->assertSame('150203', $envio->getPartida()->getUbigeo());
        $this->assertSame(['20000000002', '100101'], [$envio->getTransportista()->getNumDoc(), $envio->getTransportista()->getRegistroMtc()]);
        $this->assertSame(['Principal', '01', '00000011', 'Juan', 'Perez', 'AAAAA'], [
            $envio->getConductores()[0]->getTipo(), $envio->getConductores()[0]->getTipoDoc(), $envio->getConductores()[0]->getNumDoc(),
            $envio->getConductores()[0]->getNombres(), $envio->getConductores()[0]->getApellidos(), $envio->getConductores()[0]->getLicencia(),
        ]);
        $this->assertSame(['AAA-111', '1111', '2222', '000001'], [
            $envio->getVehiculo()->getPlaca(), $envio->getVehiculo()->getTarjetaCirculacion(),
            $envio->getVehiculo()->getAutorizacion()->getNumero(), $envio->getVehiculo()->getAutorizacion()->getEntidad(),
        ]);
        $this->assertSame('BBB-111', $envio->getVehiculo()->getSecundarios()[0]->getPlaca());
        $this->assertNull($envio->getVehiculo()->getSecundarios()[0]->getSecundarios());
        $this->assertSame(['02', 'Aeropuerto 1'], [$envio->getAeropuerto()->getCodigo(), $envio->getAeropuerto()->getNombre()]);
        $this->assertNull($envio->getPuerto());

        $this->assertContainsOnlyInstancesOf(Contenedor::class, $envio->getContenedores());
        $this->assertSame(['1', '0000001'], [$envio->getContenedores()[0]->getNumero(), $envio->getContenedores()[0]->getPrecinto()]);

        $detail = $parsed->getItems()[1];
        $this->assertSame([0.1234567891, 'KGM', 'PROD 2', 'PROD2', 'P002'], [
            $detail->getCantidad(), $detail->getUnidad(), $detail->getDescripcion(), $detail->getCodigo(), $detail->getCodSunat(),
        ]);
        $this->assertSame(['CONCEPTO', '01', 'TEST'], [
            $detail->getAtributos()[0]->getNombre(), $detail->getAtributos()[0]->getCodigo(), $detail->getAtributos()[0]->getValor(),
        ]);
    }

    /**
     * Las guías anteriores a 2022 (cbc:CustomizationID 1.0) no se soportan.
     *
     * @dataProvider unsupportedProvider
     */
    public function testUnsupported(string $xml, string $message): void
    {
        $this->expectException(XmlParserException::class);
        $this->expectExceptionMessage($message);

        (new DespatchParser())->parse($xml);
    }

    public function unsupportedProvider(): array
    {
        $guia = $this->minimalXml('');

        return [
            'guía 1.0' => [str_replace('<cbc:CustomizationID>2.0<', '<cbc:CustomizationID>1.0<', $guia), 'cbc:CustomizationID 1.0'],
            'sin CustomizationID' => [str_replace('<cbc:CustomizationID>2.0</cbc:CustomizationID>', '', $guia), 'sin cbc:CustomizationID'],
            'otro comprobante' => ['<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>', 'DespatchAdvice'],
        ];
    }

    /**
     * Guías 2022 mínimas: los elementos ausentes quedan en null.
     */
    public function testMissingElements(): void
    {
        $parser = new DespatchParser();

        /** @var Despatch $minimal */
        $minimal = $parser->parse($this->minimalXml('', '<cac:DespatchLine><cbc:ID>1</cbc:ID></cac:DespatchLine>'));
        $this->assertSame('2026-11-30 00:00:00', $minimal->getFechaEmision()->format('Y-m-d H:i:s'));
        $this->assertNull($minimal->getEnvio());
        $this->assertNull($minimal->getDestinatario());
        $this->assertNull($minimal->getDocsRelacionados());
        $this->assertNull($minimal->getItems()[0]->getCantidad());
        $this->assertNull($minimal->getItems()[0]->getAtributos());

        /** @var Despatch $partial */
        $partial = $parser->parse($this->minimalXml(
            '<cac:Shipment><cac:ShipmentStage><cac:DriverPerson/></cac:ShipmentStage><cac:Delivery/></cac:Shipment>'
        ));
        $envio = $partial->getEnvio();
        $this->assertNull($envio->getTransportista());
        $this->assertNull($envio->getFechaTraslado());
        $this->assertNull($envio->getConductores()[0]->getNumDoc());
        $this->assertNull($envio->getLlegada());
        $this->assertNull($envio->getPartida());
        $this->assertNull($envio->getAutorizacionRemitente());
        $this->assertNull($envio->getVehiculo());
        $this->assertNull($envio->getPesoTotal());

        /** @var Despatch $otherLocation */
        $otherLocation = $parser->parse($this->minimalXml(
            '<cac:Shipment><cac:FirstArrivalPortLocation><cbc:ID>X</cbc:ID><cbc:LocationTypeCode>3</cbc:LocationTypeCode></cac:FirstArrivalPortLocation></cac:Shipment>'
        ));
        $this->assertNull($otherLocation->getEnvio()->getPuerto());
        $this->assertNull($otherLocation->getEnvio()->getAeropuerto());
        $this->assertNull($otherLocation->getEnvio()->getModalidad());
    }

    public function testFromDocument(): void
    {
        $doc = new \DOMDocument();
        $doc->loadXML($this->build($this->createDespatch()));

        $this->assertSame('T001', (new DespatchParser())->parse($doc)->getSerie());
    }

    public function testInvalidXml(): void
    {
        $this->expectException(XmlParserException::class);

        (new DespatchParser())->parse('texto');
    }

    private function minimalXml(string $shipment, string $lines = ''): string
    {
        return '<?xml version="1.0" encoding="utf-8"?>'
            .'<DespatchAdvice xmlns="urn:oasis:names:specification:ubl:schema:xsd:DespatchAdvice-2"'
            .' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            .' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            .'<cbc:CustomizationID>2.0</cbc:CustomizationID><cbc:ID>T001-1</cbc:ID><cbc:IssueDate>2026-11-30</cbc:IssueDate>'
            .'<cbc:DespatchAdviceTypeCode>09</cbc:DespatchAdviceTypeCode>'
            .'<cac:DespatchSupplierParty><cac:Party><cac:PartyIdentification><cbc:ID>20123456789</cbc:ID></cac:PartyIdentification></cac:Party></cac:DespatchSupplierParty>'
            .$shipment.$lines
            .'</DespatchAdvice>';
    }

    private function createDespatch(): Despatch
    {
        /** @var Despatch $despatch */
        $despatch = (new GeneratorFactory())->create(DespatchStore::class)->create();

        return $despatch;
    }

    private function build(Despatch $despatch): string
    {
        return (string)(new DespatchBuilder(['cache' => false, 'strict_variables' => true]))->build($despatch);
    }
}
