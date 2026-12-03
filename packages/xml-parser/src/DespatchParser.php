<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use DOMElement;
use DOMNode;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\Autorizacion;
use Greenter\Model\Despatch\Contenedor;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Direction;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Puerto;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\TimeZonePe;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Guía de remisión electrónica 2022 (cbc:CustomizationID 2.0), remitente (09) o transportista (31).
 *
 * Las guías anteriores a 2022 (cbc:CustomizationID 1.0) no se soportan.
 *
 * Lee los campos que genera la plantilla despatch2022 de greenter/xml: el XML generado desde el resultado es igual
 * al original. Las fechas se interpretan en la hora de Perú (America/Lima), como las escribe greenter/xml, y los
 * contenedores se leen siempre como Contenedor (número y precinto).
 */
class DespatchParser implements DocumentParserInterface
{
    use XmlLoaderTrait;

    /**
     * cbc:CustomizationID de la guía 2022.
     */
    public const CUSTOMIZATION_ID = '2.0';

    private const LOCATION_PORT = '1';
    private const LOCATION_AIRPORT = '2';

    private XPathReader $reader;

    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es una guía 2022
     */
    public function parse($value): ?DocumentInterface
    {
        $this->reader = $this->load($value);
        $xml = $this->reader;
        $root = $xml->getRoot();
        if ($root === null || $root->localName !== 'DespatchAdvice') {
            throw new XmlParserException('Se esperaba una guía de remisión DespatchAdvice.');
        }

        $customization = $xml->getValue('cbc:CustomizationID');
        if ($customization === null || trim($customization) !== self::CUSTOMIZATION_ID) {
            throw new XmlParserException(sprintf(
                'Guía de remisión no soportada (%s): solo se soporta la guía 2022 (cbc:CustomizationID %s).',
                $customization === null ? 'sin cbc:CustomizationID' : 'cbc:CustomizationID '.trim($customization),
                self::CUSTOMIZATION_ID
            ));
        }

        [$serie, $correlativo] = array_pad(explode('-', (string)$xml->getValue('cbc:ID'), 2), 2, null);

        $despatch = new Despatch();
        $despatch->setVersion('2022')
            ->setTipoDoc($xml->getValue('cbc:DespatchAdviceTypeCode'))
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($this->getDate('cbc:IssueDate', null, 'cbc:IssueTime'))
            ->setObservacion($xml->getValue('cbc:Note'))
            ->setAddDocs($this->getAdditionalDocs())
            ->setCompany($this->getCompany())
            ->setDestinatario($this->getClient('cac:DeliveryCustomerParty'))
            ->setComprador($this->getClient('cac:BuyerCustomerParty'))
            ->setTercero($this->getClient('cac:SellerSupplierParty'))
            ->setEnvio($this->getShipment())
            ->setDetails($this->getDetails());

        return $despatch;
    }

    /**
     * @return AdditionalDoc[]|null
     */
    private function getAdditionalDocs(): ?array
    {
        $xml = $this->reader;
        $docs = [];
        foreach ($xml->getNodes('cac:AdditionalDocumentReference') as $node) {
            $docs[] = (new AdditionalDoc())
                ->setNro($xml->getValue('cbc:ID', $node))
                ->setTipo($xml->getValue('cbc:DocumentTypeCode', $node))
                ->setTipoDesc($xml->getValue('cbc:DocumentType', $node))
                ->setEmisor($xml->getValue('cac:IssuerParty/cac:PartyIdentification/cbc:ID', $node));
        }

        return $docs !== [] ? $docs : null;
    }

    private function getCompany(): Company
    {
        $xml = $this->reader;
        $party = $xml->getNode('cac:DespatchSupplierParty/cac:Party');

        return (new Company())
            ->setRuc($xml->getValue('cac:PartyIdentification/cbc:ID', $party))
            ->setRazonSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party));
    }

    private function getClient(string $query): ?Client
    {
        $xml = $this->reader;
        $party = $xml->getNode($query.'/cac:Party');
        $id = $party !== null ? $xml->getNode('cac:PartyIdentification/cbc:ID', $party) : null;
        if ($id === null) {
            return null;
        }

        return (new Client())
            ->setTipoDoc($id->getAttribute('schemeID'))
            ->setNumDoc($id->nodeValue)
            ->setRznSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party));
    }

    private function getShipment(): ?Shipment
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:Shipment');
        if ($node === null) {
            return null;
        }

        $shipment = (new Shipment())
            ->setCodTraslado($xml->getValue('cbc:HandlingCode', $node))
            ->setDesTraslado($xml->getValue('cbc:HandlingInstructions', $node))
            ->setSustentoPeso($xml->getValue('cbc:Information', $node))
            ->setPesoItems($this->getFloat('cbc:NetWeightMeasure', $node))
            ->setNumBultos($this->getInt('cbc:TotalTransportHandlingUnitQuantity', $node))
            ->setIndicadores($this->getValues('cbc:SpecialInstructions', $node));

        $weight = $xml->getNode('cbc:GrossWeightMeasure', $node);
        if ($weight !== null) {
            $shipment->setPesoTotal((float)$weight->nodeValue)
                ->setUndPesoTotal($weight->getAttribute('unitCode'));
        }

        $this->loadStage($shipment, $xml->getNode('cac:ShipmentStage', $node));
        $this->loadDelivery($shipment, $xml->getNode('cac:Delivery', $node));
        $this->loadTransportUnits($shipment, $node);
        $this->loadPort($shipment, $xml->getNode('cac:FirstArrivalPortLocation', $node));

        return $shipment;
    }

    private function loadStage(Shipment $shipment, ?DOMElement $stage): void
    {
        if ($stage === null) {
            return;
        }

        $xml = $this->reader;
        $shipment->setModTraslado($xml->getValue('cbc:TransportModeCode', $stage))
            ->setFecTraslado($this->getDate('cac:TransitPeriod/cbc:StartDate', $stage))
            ->setFecEntregaBienes($this->getDate('cac:LoadingTransportEvent/cbc:OccurrenceDate', $stage))
            ->setTransportista($this->getCarrier($xml->getNode('cac:CarrierParty', $stage)))
            ->setChoferes($this->getDrivers($stage));
    }

    private function getCarrier(?DOMElement $party): ?Transportist
    {
        if ($party === null) {
            return null;
        }

        $xml = $this->reader;
        $id = $xml->getNode('cac:PartyIdentification/cbc:ID', $party);

        return (new Transportist())
            ->setTipoDoc($id !== null ? $id->getAttribute('schemeID') : null)
            ->setNumDoc($id !== null ? $id->nodeValue : null)
            ->setRznSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setNroMtc($xml->getValue('cac:PartyLegalEntity/cbc:CompanyID', $party))
            ->setAutorizacion($this->getAutorizacion($party));
    }

    /**
     * Autorización especial (cac:AgentParty) del remitente o del transportista.
     */
    private function getAutorizacion(?DOMElement $parent): ?Autorizacion
    {
        $id = $parent !== null ? $this->reader->getNode('cac:AgentParty/cac:PartyLegalEntity/cbc:CompanyID', $parent) : null;
        if ($id === null) {
            return null;
        }

        return (new Autorizacion())
            ->setNumero($id->nodeValue)
            ->setCodEmisor($id->getAttribute('schemeID'));
    }

    /**
     * @return Driver[]|null
     */
    private function getDrivers(DOMElement $stage): ?array
    {
        $xml = $this->reader;
        $drivers = [];
        foreach ($xml->getNodes('cac:DriverPerson', $stage) as $node) {
            $id = $xml->getNode('cbc:ID', $node);
            $drivers[] = (new Driver())
                ->setTipo($xml->getValue('cbc:JobTitle', $node))
                ->setTipoDoc($id !== null ? $id->getAttribute('schemeID') : null)
                ->setNroDoc($id !== null ? $id->nodeValue : null)
                ->setNombres($xml->getValue('cbc:FirstName', $node))
                ->setApellidos($xml->getValue('cbc:FamilyName', $node))
                ->setLicencia($xml->getValue('cac:IdentityDocumentReference/cbc:ID', $node));
        }

        return $drivers !== [] ? $drivers : null;
    }

    private function loadDelivery(Shipment $shipment, ?DOMElement $delivery): void
    {
        if ($delivery === null) {
            return;
        }

        $xml = $this->reader;
        $shipment->setLlegada($this->getDirection($xml->getNode('cac:DeliveryAddress', $delivery)))
            ->setPartida($this->getDirection($xml->getNode('cac:Despatch/cac:DespatchAddress', $delivery)))
            ->setAutorizacion($this->getAutorizacion($xml->getNode('cac:Despatch/cac:DespatchParty', $delivery)));
    }

    private function getDirection(?DOMElement $address): ?Direction
    {
        if ($address === null) {
            return null;
        }

        $xml = $this->reader;
        $direction = new Direction($xml->getValue('cbc:ID', $address), $xml->getValue('cac:AddressLine/cbc:Line', $address));
        $local = $xml->getNode('cbc:AddressTypeCode', $address);
        if ($local !== null) {
            $direction->setCodLocal($local->nodeValue)
                ->setRuc($local->hasAttribute('listID') ? $local->getAttribute('listID') : null);
        }

        return $direction
            ->setLatitud($this->getFloat('cac:LocationCoordinate/cbc:LatitudeDegreesMeasure', $address))
            ->setLongitud($this->getFloat('cac:LocationCoordinate/cbc:LongitudeDegreesMeasure', $address));
    }

    /**
     * Contenedores (cac:Package) y vehículo (cac:TransportEquipment) en cac:TransportHandlingUnit.
     */
    private function loadTransportUnits(Shipment $shipment, DOMElement $node): void
    {
        $xml = $this->reader;
        $containers = [];
        foreach ($xml->getNodes('cac:TransportHandlingUnit/cac:Package', $node) as $package) {
            $containers[] = (new Contenedor())
                ->setNumero($xml->getValue('cbc:ID', $package))
                ->setPrecinto($xml->getValue('cbc:TraceID', $package));
        }

        $shipment->setContenedores($containers !== [] ? $containers : null)
            ->setVehiculo($this->getVehicle($xml->getNode('cac:TransportHandlingUnit/cac:TransportEquipment', $node)));
    }

    private function getVehicle(?DOMElement $equipment): ?Vehicle
    {
        if ($equipment === null) {
            return null;
        }

        $secondaries = [];
        foreach ($this->reader->getNodes('cac:AttachedTransportEquipment', $equipment) as $attached) {
            /** @var DOMElement $attached */
            $secondaries[] = $this->createVehicle($attached);
        }

        return $this->createVehicle($equipment)->setSecundarios($secondaries !== [] ? $secondaries : null);
    }

    /**
     * Vehículo principal (cac:TransportEquipment) o secundario (cac:AttachedTransportEquipment).
     */
    private function createVehicle(DOMElement $equipment): Vehicle
    {
        $xml = $this->reader;
        $vehicle = (new Vehicle())
            ->setPlaca($xml->getValue('cbc:ID', $equipment))
            ->setNroCirculacion($xml->getValue('cac:ApplicableTransportMeans/cbc:RegistrationNationalityID', $equipment));

        $auth = $xml->getNode('cac:ShipmentDocumentReference/cbc:ID', $equipment);
        if ($auth !== null) {
            $vehicle->setNroAutorizacion($auth->nodeValue)
                ->setCodEmisor($auth->getAttribute('schemeID'));
        }

        return $vehicle;
    }

    private function loadPort(Shipment $shipment, ?DOMElement $location): void
    {
        if ($location === null) {
            return;
        }

        $xml = $this->reader;
        $port = (new Puerto())
            ->setCodigo($xml->getValue('cbc:ID', $location))
            ->setNombre($xml->getValue('cbc:Name', $location));

        $type = $xml->getValue('cbc:LocationTypeCode', $location);
        if ($type === self::LOCATION_AIRPORT) {
            $shipment->setAeropuerto($port);
        } elseif ($type === self::LOCATION_PORT) {
            $shipment->setPuerto($port);
        }
    }

    /**
     * @return DespatchDetail[]
     */
    private function getDetails(): array
    {
        $xml = $this->reader;
        $details = [];
        foreach ($xml->getNodes('cac:DespatchLine') as $line) {
            $quantity = $xml->getNode('cbc:DeliveredQuantity', $line);
            $item = $xml->getNode('cac:Item', $line);

            $details[] = (new DespatchDetail())
                ->setCantidad($quantity !== null ? (float)$quantity->nodeValue : null)
                ->setUnidad($quantity !== null ? $quantity->getAttribute('unitCode') : null)
                ->setDescripcion($xml->getValue('cbc:Description', $item))
                ->setCodigo($xml->getValue('cac:SellersItemIdentification/cbc:ID', $item))
                ->setCodProdGS1($xml->getValue('cac:StandardItemIdentification/cbc:ID', $item))
                ->setCodProdSunat($xml->getValue('cac:CommodityClassification/cbc:ItemClassificationCode', $item))
                ->setAtributos($this->getAttributes($item));
        }

        return $details;
    }

    /**
     * @return DetailAttribute[]|null
     */
    private function getAttributes(?DOMElement $item): ?array
    {
        if ($item === null) {
            return null;
        }

        $xml = $this->reader;
        $attributes = [];
        foreach ($xml->getNodes('cac:AdditionalItemProperty', $item) as $node) {
            $attributes[] = (new DetailAttribute())
                ->setName($xml->getValue('cbc:Name', $node))
                ->setCode($xml->getValue('cbc:NameCode', $node))
                ->setValue($xml->getValue('cbc:Value', $node));
        }

        return $attributes !== [] ? $attributes : null;
    }

    private function getDate(string $query, ?DOMNode $context = null, ?string $timeQuery = null): ?DateTime
    {
        $date = $this->reader->getValue($query, $context);
        if ($date === null || $date === '') {
            return null;
        }

        $time = $timeQuery !== null ? $this->reader->getValue($timeQuery, $context) : null;

        return new DateTime($time ? "$date $time" : $date, new DateTimeZone(TimeZonePe::DEFAULT));
    }

    private function getFloat(string $query, ?DOMNode $context): ?float
    {
        $value = $this->reader->getValue($query, $context);

        return $value !== null && $value !== '' ? (float)$value : null;
    }

    private function getInt(string $query, ?DOMNode $context): ?int
    {
        $value = $this->reader->getValue($query, $context);

        return $value !== null && $value !== '' ? (int)$value : null;
    }

    /**
     * @return string[]|null
     */
    private function getValues(string $query, ?DOMNode $context): ?array
    {
        $values = [];
        foreach ($this->reader->getNodes($query, $context) as $node) {
            $values[] = (string)$node->nodeValue;
        }

        return $values !== [] ? $values : null;
    }
}
