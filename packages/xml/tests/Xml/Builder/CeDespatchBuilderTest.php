<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/08/2017
 * Time: 03:18 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use Tests\Fixtures\Generator\DespatchStore;
use Greenter\Model\Despatch\Autorizacion;
use Greenter\Model\Despatch\Contenedor;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Sale\DetailAttribute;
use PHPUnit\Framework\TestCase;

/**
 * Class CeDespatchBuilderTest
 * @package Tests\Greenter\Xml\Builder
 */
class CeDespatchBuilderTest extends TestCase
{
    use CeBuilderTrait;
    use XsdValidatorTrait;

    public function testCreateXmlDespatch()
    {
        $despatch = $this->createDocument(DespatchStore::class);

        $xml = $this->build($despatch);

        $this->assertSchema($xml);
    }

    public function testAutorizacionesEspecialesYContenedoresConPrecinto()
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);
        $envio = $despatch->getEnvio();
        $envio->setAutorizacionRemitente((new Autorizacion())->setNumero('AUT-REM-2026-01')->setEntidad('06'))
            ->setContenedores([
                (new Contenedor())->setNumero('MSKU1234567')->setPrecinto('PE45879'),
                (new Contenedor())->setNumero('TGHU7654321'),
            ]);
        $envio->getTransportista()->setAutorizacion((new Autorizacion())->setNumero('AUT-TRA-77')->setEntidad('10'));

        $xml = $this->build($despatch);
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $remitente = '/*/cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchParty/cac:AgentParty/cac:PartyLegalEntity/cbc:CompanyID';
        $transportista = '/*/cac:Shipment/cac:ShipmentStage/cac:CarrierParty/cac:AgentParty/cac:PartyLegalEntity/cbc:CompanyID';
        $valores = fn (string $ruta) => [
            $xpath->evaluate('string('.$ruta.')'), $xpath->evaluate('string('.$ruta.'/@schemeID)'),
            $xpath->evaluate('string('.$ruta.'/@schemeName)'), $xpath->evaluate('string('.$ruta.'/@schemeAgencyName)'),
        ];
        $this->assertSame(['AUT-REM-2026-01', '06', 'Entidad Autorizadora', 'PE:SUNAT'], $valores($remitente));
        $this->assertSame(['AUT-TRA-77', '10', 'Entidad Autorizadora', 'PE:SUNAT'], $valores($transportista));
        // El número de contenedor en cbc:ID y el precinto en cbc:TraceID (campos 28 a 31); sin precinto, sin TraceID.
        $paquetes = $xpath->query('/*/cac:Shipment/cac:TransportHandlingUnit/cac:Package');
        $this->assertSame(2, $paquetes->length);
        $this->assertSame(['MSKU1234567', 'PE45879'], [
            $xpath->evaluate('string(cbc:ID)', $paquetes->item(0)), $xpath->evaluate('string(cbc:TraceID)', $paquetes->item(0)),
        ]);
        $this->assertSame(['TGHU7654321', 0], [
            $xpath->evaluate('string(cbc:ID)', $paquetes->item(1)), $xpath->query('cbc:TraceID', $paquetes->item(1))->length,
        ]);
        $this->assertSchema($xml);
    }

    /**
     * Georreferencia de los puntos de partida y llegada (cac:LocationCoordinate, al final del cac:Address),
     * GTIN del bien (StandardItemIdentification, entre el código del bien y la clasificación SUNAT)
     * y el número MTC del transportista, que no se escribe vacío.
     */
    public function testGeorreferenciaGtinYMtcVacio()
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);
        $envio = $despatch->getEnvio();
        $envio->getPartida()->setLatitud(-12.04637)->setLongitud(-77.04279412);
        $envio->getLlegada()->setLatitud(-16.409047)->setLongitud(-71.537451);
        $envio->getTransportista()->setRegistroMtc(null);
        $despatch->getItems()[0]->setGtin('7750182000014');
        $despatch->getItems()[1]->setGtin('1234567');

        $xml = $this->build($despatch);
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $partida = '/*/cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchAddress/cac:LocationCoordinate';
        $llegada = '/*/cac:Shipment/cac:Delivery/cac:DeliveryAddress/cac:LocationCoordinate';

        $this->assertSame(['-12.04637', 'DD', '-77.04279412', 'DD'], [
            $xpath->evaluate("string($partida/cbc:LatitudeDegreesMeasure)"),
            $xpath->evaluate("string($partida/cbc:LatitudeDegreesMeasure/@unitCode)"),
            $xpath->evaluate("string($partida/cbc:LongitudeDegreesMeasure)"),
            $xpath->evaluate("string($partida/cbc:LongitudeDegreesMeasure/@unitCode)"),
        ]);
        $this->assertSame(['-16.409047', '-71.537451'], [
            $xpath->evaluate("string($llegada/cbc:LatitudeDegreesMeasure)"),
            $xpath->evaluate("string($llegada/cbc:LongitudeDegreesMeasure)"),
        ]);
        // La coordenada es lo último del cac:Address, después de cac:AddressLine.
        $this->assertSame(0, $xpath->query("$partida/following-sibling::*")->length);
        $this->assertSame(1, $xpath->query("$partida/preceding-sibling::cac:AddressLine")->length);

        $item = '/*/cac:DespatchLine[%d]/cac:Item';
        $this->assertSame(['7750182000014', 'GTIN-13'], [
            $xpath->evaluate('string('.sprintf($item, 1).'/cac:StandardItemIdentification/cbc:ID)'),
            $xpath->evaluate('string('.sprintf($item, 1).'/cac:StandardItemIdentification/cbc:ID/@schemeID)'),
        ]);
        // Un GTIN de longitud no válida se escribe sin schemeID.
        $this->assertSame(0, $xpath->query(sprintf($item, 2).'/cac:StandardItemIdentification/cbc:ID[@schemeID]')->length);
        $this->assertSame(1, $xpath->query(sprintf($item, 1).'/cac:SellersItemIdentification/following-sibling::cac:StandardItemIdentification/following-sibling::cac:CommodityClassification')->length);

        $this->assertSame(0, $xpath->query('/*/cac:Shipment/cac:ShipmentStage/cac:CarrierParty/cac:PartyLegalEntity/cbc:CompanyID')->length);
        $this->assertSchema($xml);
    }

    /**
     * Un atributo de línea cuyo valor es '0' se escribe: el indicador de bien normalizado (7022)
     * y el de contenedor vacío (7028) son '0' o '1', y las reglas de GRE piden el cbc:Value
     * siempre que el concepto existe. Sin valor (null), no se escribe el tag.
     */
    public function testAtributoDeLineaConValorCero()
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);
        $despatch->getItems()[0]->setAtributos([
            (new DetailAttribute())->setCodigo('7028')->setNombre('Indicador de contenedor vacio')->setValor('0'),
            (new DetailAttribute())->setCodigo('7022')->setNombre('Indicador de bien normalizado')->setValor('1'),
            (new DetailAttribute())->setCodigo('7020')->setNombre('Partida arancelaria'),
        ]);

        $xml = $this->build($despatch);
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $prop = '/*/cac:DespatchLine[1]/cac:Item/cac:AdditionalItemProperty';

        $this->assertSame(1, $xpath->query("{$prop}[cbc:NameCode='7028']/cbc:Value")->length);
        $this->assertSame('0', $xpath->evaluate("string({$prop}[cbc:NameCode='7028']/cbc:Value)"));
        $this->assertSame('1', $xpath->evaluate("string({$prop}[cbc:NameCode='7022']/cbc:Value)"));
        $this->assertSame(0, $xpath->query("{$prop}[cbc:NameCode='7020']/cbc:Value")->length);
    }

    /**
     * Motivo 19 con documento 92 (cita del terminal portuario): SUNAT no permite pesos, bultos, contenedores
     * ni bienes (ERR-3623 a 3630), y el XSD exige una línea con cbc:ID, cac:OrderLineReference y cac:Item.
     *
     * @dataProvider sinBienesProvider
     */
    public function testMotivo19ConDocumento92SinPesoNiBienes(?array $items)
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);
        $despatch->setItems($items);
        $despatch->getDocsRelacionados()[0]->setTipo('92')->setNumero('123456');
        $despatch->getEnvio()
            ->setCodMotivo('19')
            ->setPesoTotal(null)
            ->setUnidadPeso(null)
            ->setPesoItems(null)
            ->setSustentoPeso(null)
            ->setBultos(null)
            ->setContenedores(null);

        $xml = $this->build($despatch);
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        $this->assertSame(0, $xpath->query('/*/cac:Shipment/cbc:GrossWeightMeasure')->length);
        $this->assertSame(1, $xpath->query('/*/cac:DespatchLine')->length);
        $this->assertSame('1', $xpath->evaluate('string(/*/cac:DespatchLine/cbc:ID)'));
        $this->assertSame('1', $xpath->evaluate('string(/*/cac:DespatchLine/cac:OrderLineReference/cbc:LineID)'));
        $this->assertSame(0, $xpath->query('/*/cac:DespatchLine/cbc:DeliveredQuantity')->length);
        $this->assertSame(1, $xpath->query('/*/cac:DespatchLine/cac:Item[not(*)]')->length);
        $this->assertSchema($xml);
    }

    public function sinBienesProvider(): array
    {
        return [
            'sin asignar' => [null],
            'vacío' => [[]],
            'línea sin datos' => [[new DespatchDetail()]],
        ];
    }

    public function testSinGeorreferenciaNiGtinNoSeEscriben()
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);

        $xml = $this->build($despatch);
        $this->assertStringNotContainsString('<cac:LocationCoordinate>', $xml);
        $this->assertStringNotContainsString('<cac:StandardItemIdentification>', $xml);
        $this->assertStringContainsString('<cbc:CompanyID>', $xml);
    }

    public function testContenedoresSinDatosOpcionales()
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);

        $xml = $this->build($despatch);
        $this->assertStringContainsString('<cbc:ID>1</cbc:ID>', $xml);
        $this->assertStringContainsString('<cbc:TraceID>0000001</cbc:TraceID>', $xml);
        $this->assertStringNotContainsString('<cac:AgentParty>', $xml);
        $this->assertStringNotContainsString('<cac:DespatchParty>', $xml);
    }

    public function testDespatchFilename()
    {
        /**@var $despatch Despatch*/
        $despatch= $this->createDocument(DespatchStore::class);
        $filename = $despatch->getName();

        $this->assertEquals($this->getFilename($despatch), $filename);
    }

    private function getFileName(Despatch $despatch)
    {
        $parts = [
            $despatch->getEmisor()->getRuc(),
            '09',
            $despatch->getSerie(),
            $despatch->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}