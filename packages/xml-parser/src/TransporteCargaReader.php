<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\TramoTransporte;
use Greenter\Model\Sale\TransporteCarga;
use Greenter\Model\Sale\VehiculoTransporte;
use Greenter\XmlUtils\XPathReader;

/**
 * Detracción del servicio de transporte de carga (tipo de operación 1004): cac:InvoiceLine/cac:Delivery de la
 * factura UBL 2.1.
 *
 * @internal
 */
final class TransporteCargaReader
{
    use ValueConverterTrait;

    private XPathReader $reader;

    public function __construct(XPathReader $reader)
    {
        $this->reader = $reader;
    }

    public function read(DOMElement $delivery): TransporteCarga
    {
        $xml = $this->reader;
        $tramos = [];
        foreach ($xml->getNodes('cac:Shipment/cac:Consignment', $delivery) as $consignment) {
            /** @var DOMElement $consignment */
            $tramos[] = $this->getTramo($consignment);
        }

        return (new TransporteCarga())
            ->setOrigen($this->getAddress($xml->getNode('cac:Despatch/cac:DespatchAddress', $delivery)))
            ->setDestino($this->getAddress($xml->getNode('cac:DeliveryLocation/cac:Address', $delivery)))
            ->setDetalleViaje($xml->getValue('cac:Despatch/cbc:Instructions', $delivery))
            ->setValorReferencial($this->getFloat('cac:DeliveryTerms[cbc:ID="01"]/cbc:Amount', $delivery))
            ->setValorCargaEfectiva($this->getFloat('cac:DeliveryTerms[cbc:ID="02"]/cbc:Amount', $delivery))
            ->setValorCargaUtil($this->getFloat('cac:DeliveryTerms[cbc:ID="03"]/cbc:Amount', $delivery))
            ->setTramos($tramos !== [] ? $tramos : null);
    }

    private function getTramo(DOMElement $consignment): TramoTransporte
    {
        $xml = $this->reader;
        $vehiculos = [];
        foreach ($xml->getNodes('cac:TransportHandlingUnit', $consignment) as $unit) {
            /** @var DOMElement $unit */
            $vehiculos[] = $this->getVehiculo($unit);
        }

        return (new TramoTransporte())
            ->setId($xml->getValue('cbc:ID', $consignment))
            ->setUbigeoOrigen($xml->getValue('cac:PlannedPickupTransportEvent/cac:Location/cbc:ID', $consignment))
            ->setUbigeoDestino($xml->getValue('cac:PlannedDeliveryTransportEvent/cac:Location/cbc:ID', $consignment))
            ->setDescripcion($xml->getValue('cbc:CarrierServiceInstructions', $consignment))
            ->setValorCargaEfectiva($this->getFloat('cac:DeliveryTerms/cbc:Amount', $consignment))
            ->setValorCargaNominal($this->getFloat('cbc:DeclaredForCarriageValueAmount', $consignment))
            ->setVehiculos($vehiculos);
    }

    private function getVehiculo(DOMElement $unit): VehiculoTransporte
    {
        $xml = $this->reader;
        $retorno = $xml->getValue('cac:TransportEquipment/cbc:ReturnabilityIndicator', $unit);

        return (new VehiculoTransporte())
            ->setConfiguracion($xml->getValue('cac:TransportEquipment/cbc:SizeTypeCode', $unit))
            ->setCargaUtil($this->getFloat('cac:MeasurementDimension[cbc:AttributeID="01"]/cbc:Measure', $unit))
            ->setCargaEfectiva($this->getFloat('cac:MeasurementDimension[cbc:AttributeID="02"]/cbc:Measure', $unit))
            ->setValorReferencialTm($this->getFloat('cac:TransportEquipment/cac:Delivery/cac:DeliveryTerms/cbc:Amount', $unit))
            ->setRetornoVacio($retorno === null ? null : trim($retorno) === 'true');
    }

    private function getAddress(?DOMElement $node): ?Address
    {
        if ($node === null) {
            return null;
        }

        return (new Address())
            ->setUbigueo($this->reader->getValue('cbc:ID', $node))
            ->setDireccion($this->reader->getValue('cac:AddressLine/cbc:Line', $node));
    }

    private function getFloat(string $query, DOMElement $context): ?float
    {
        return $this->toFloat($this->reader->getValue($query, $context));
    }
}
