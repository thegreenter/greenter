<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DOMElement;
use DOMNode;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\Autorizacion;
use Greenter\Model\Despatch\Contenedor;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Puerto;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Guía de remisión electrónica 2022 (cbc:CustomizationID 2.0), remitente (09) o transportista (31).
 *
 * Las guías anteriores a 2022 (cbc:CustomizationID 1.0) no se soportan.
 *
 * Lee los campos que genera la plantilla despatch de greenter/xml: el XML generado desde el resultado es igual
 * al original. Las fechas se interpretan en la hora de Perú (America/Lima), como las escribe greenter/xml.
 */
class DespatchParser implements DocumentParserInterface
{
    use XmlLoaderTrait;
    use ValueConverterTrait;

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

        [$serie, $correlativo] = $this->splitId($xml->getValue('cbc:ID'), 2);

        $despatch = new Despatch();
        $despatch->setTipoDoc($xml->getValue('cbc:DespatchAdviceTypeCode'))
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($this->getDate('cbc:IssueDate', null, 'cbc:IssueTime'))
            ->setObservacion($xml->getValue('cbc:Note'))
            ->setDocsRelacionados($this->getAdditionalDocs())
            ->setEmisor($this->getCompany())
            ->setDestinatario($this->getClient('cac:DeliveryCustomerParty'))
            ->setComprador($this->getClient('cac:BuyerCustomerParty'))
            ->setProveedor($this->getClient('cac:SellerSupplierParty'))
            ->setEnvio($this->getShipment())
            ->setItems($this->getDetails());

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
                ->setNumero($xml->getValue('cbc:ID', $node))
                ->setTipo($xml->getValue('cbc:DocumentTypeCode', $node))
                ->setTipoDesc($xml->getValue('cbc:DocumentType', $node))
                ->setRucEmisor($xml->getValue('cac:IssuerParty/cac:PartyIdentification/cbc:ID', $node));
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
            ->setRazonSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party));
    }

    private function getShipment(): ?Shipment
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:Shipment');
        if ($node === null) {
            return null;
        }

        $shipment = (new Shipment())
            ->setCodMotivo($xml->getValue('cbc:HandlingCode', $node))
            ->setMotivo($xml->getValue('cbc:HandlingInstructions', $node))
            ->setSustentoPeso($xml->getValue('cbc:Information', $node))
            ->setPesoItems($this->getFloat('cbc:NetWeightMeasure', $node))
            ->setBultos($this->getInt('cbc:TotalTransportHandlingUnitQuantity', $node))
            ->setIndicadores($this->getValues('cbc:SpecialInstructions', $node));

        $weight = $xml->getNode('cbc:GrossWeightMeasure', $node);
        if ($weight !== null) {
            $shipment->setPesoTotal((float)$weight->nodeValue)
                ->setUnidadPeso($weight->getAttribute('unitCode'));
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
        $shipment->setModalidad($xml->getValue('cbc:TransportModeCode', $stage))
            ->setFechaTraslado($this->getDate('cac:TransitPeriod/cbc:StartDate', $stage))
            ->setFechaEntrega($this->getDate('cac:LoadingTransportEvent/cbc:OccurrenceDate', $stage))
            ->setTransportista($this->getCarrier($xml->getNode('cac:CarrierParty', $stage)))
            ->setConductores($this->getDrivers($stage));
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
            ->setRazonSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setRegistroMtc($xml->getValue('cac:PartyLegalEntity/cbc:CompanyID', $party))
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
            ->setEntidad($id->getAttribute('schemeID'));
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
                ->setNumDoc($id !== null ? $id->nodeValue : null)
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
        $shipment->setLlegada($this->getLocation($xml->getNode('cac:DeliveryAddress', $delivery)))
            ->setPartida($this->getLocation($xml->getNode('cac:Despatch/cac:DespatchAddress', $delivery)))
            ->setAutorizacionRemitente($this->getAutorizacion($xml->getNode('cac:Despatch/cac:DespatchParty', $delivery)));
    }

    private function getLocation(?DOMElement $address): ?Location
    {
        if ($address === null) {
            return null;
        }

        $xml = $this->reader;
        $direction = new Location($xml->getValue('cbc:ID', $address), $xml->getValue('cac:AddressLine/cbc:Line', $address));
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
            ->setTarjetaCirculacion($xml->getValue('cac:ApplicableTransportMeans/cbc:RegistrationNationalityID', $equipment));

        $auth = $xml->getNode('cac:ShipmentDocumentReference/cbc:ID', $equipment);
        if ($auth !== null) {
            $vehicle->setAutorizacion((new Autorizacion())->setNumero($auth->nodeValue)->setEntidad($auth->getAttribute('schemeID')));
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
            // Guía sin bienes: la línea solo existe porque la exige el XSD.
            if ($quantity === null && $item !== null && $item->childElementCount === 0) {
                continue;
            }

            $details[] = (new DespatchDetail())
                ->setCantidad($quantity !== null ? (float)$quantity->nodeValue : null)
                ->setUnidad($quantity !== null ? $quantity->getAttribute('unitCode') : null)
                ->setDescripcion($xml->getValue('cbc:Description', $item))
                ->setCodigo($xml->getValue('cac:SellersItemIdentification/cbc:ID', $item))
                ->setGtin($xml->getValue('cac:StandardItemIdentification/cbc:ID', $item))
                ->setCodSunat($xml->getValue('cac:CommodityClassification/cbc:ItemClassificationCode', $item))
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
                ->setNombre($xml->getValue('cbc:Name', $node))
                ->setCodigo($xml->getValue('cbc:NameCode', $node))
                ->setValor($xml->getValue('cbc:Value', $node));
        }

        return $attributes !== [] ? $attributes : null;
    }

    private function getDate(string $query, ?DOMNode $context = null, ?string $timeQuery = null): ?DateTime
    {
        $time = $timeQuery !== null ? $this->reader->getValue($timeQuery, $context) : null;

        return $this->toDate($this->reader->getValue($query, $context), $time);
    }

    private function getFloat(string $query, ?DOMNode $context): ?float
    {
        return $this->toFloat($this->reader->getValue($query, $context));
    }

    private function getInt(string $query, ?DOMNode $context): ?int
    {
        return $this->toInt($this->reader->getValue($query, $context));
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
