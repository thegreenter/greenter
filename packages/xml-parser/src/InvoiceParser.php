<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 05/10/2017
 * Time: 08:14
 */

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use DOMNode;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\MedioPago;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;
use Greenter\Model\Sale\TramoTransporte;
use Greenter\Model\Sale\TransporteCarga;
use Greenter\Model\Sale\VehiculoTransporte;

/**
 * Factura y boleta UBL 2.1 (cbc:UBLVersionID 2.1).
 *
 * Lee los campos que genera la plantilla invoice2.1 de greenter/xml: el XML generado desde el resultado es igual al
 * original. Los XML UBL 2.0 no se soportan.
 */
class InvoiceParser extends AbstractSaleParser
{
    /**
     * Códigos de percepción del catálogo 53.
     */
    private const PERCEPTION_CODES = ['51', '52', '53'];

    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es una factura UBL 2.1
     */
    public function parse($value): ?DocumentInterface
    {
        $xml = $this->loadReader($value, ['Invoice']);

        $invoice = new Invoice();
        $this->loadSale($invoice, 'InvoiceLine', 'InvoicedQuantity');

        $type = $xml->getNode('cbc:InvoiceTypeCode');
        $invoice->setTipoDoc($type !== null ? $type->nodeValue : null)
            ->setTipoOperacion($type !== null && $type->hasAttribute('listID') ? $type->getAttribute('listID') : null)
            ->setFecVencimiento($this->getDate('cbc:DueDate'))
            ->setObservacion($xml->getValue('cbc:Note[not(@languageLocaleID)]'))
            ->setAnticipos($this->getAnticipos())
            ->setAgenteVentas($this->getAgenteVentas())
            ->setSeller($this->getParty($xml->getNode('cac:SellerSupplierParty/cac:Party')))
            ->setDireccionEntrega($this->getAddress($xml->getNode('cac:Delivery/cac:DeliveryLocation/cac:Address')))
            ->setDireccionDestino($this->getAddress($xml->getNode('cac:AccountingCustomerParty/cac:Party/cac:PhysicalLocation/cac:Address')))
            ->setIncoterm($xml->getValue('cac:DeliveryTerms/cbc:ID'))
            ->setMedioPago($this->getMedioPago())
            ->setDetraccion($this->getDetraccion());

        $this->loadAllowanceCharges($invoice);
        $this->loadTransporteCarga($invoice);

        $total = $xml->getNode('cac:LegalMonetaryTotal');
        $this->loadMonetaryTotal($invoice, $total);
        $invoice->setValorVenta($this->getFloat('cbc:LineExtensionAmount', $total))
            ->setSubTotal($this->getFloat('cbc:TaxInclusiveAmount', $total))
            ->setSumOtrosDescuentos($this->getFloat('cbc:AllowanceTotalAmount', $total))
            ->setTotalAnticipos($this->getFloat('cbc:PrepaidAmount', $total));

        return $invoice;
    }

    /**
     * Anticipos: cac:AdditionalDocumentReference con cbc:DocumentStatusCode y su cac:PrepaidPayment.
     *
     * @return Prepayment[]|null
     */
    private function getAnticipos(): ?array
    {
        $xml = $this->reader;
        $payments = $xml->getNodes('cac:PrepaidPayment');
        $anticipos = [];
        foreach ($xml->getNodes('cac:AdditionalDocumentReference[cbc:DocumentStatusCode]') as $index => $node) {
            $status = trim((string)$xml->getValue('cbc:DocumentStatusCode', $node));
            $payment = $xml->getNode('cac:PrepaidPayment[normalize-space(cbc:ID)="'.$status.'"]') ?? $payments->item($index);
            $anticipos[] = (new Prepayment())
                ->setNroDocRel($xml->getValue('cbc:ID', $node))
                ->setTipoDocRel($xml->getValue('cbc:DocumentTypeCode', $node))
                ->setTotal($this->getFloat('cbc:PaidAmount', $payment));
        }

        return $anticipos !== [] ? $anticipos : null;
    }

    /**
     * Agente de ventas (cac:AgentParty del emisor, tipo de operación 0302).
     */
    private function getAgenteVentas(): ?Client
    {
        $id = $this->reader->getNode('cac:AccountingSupplierParty/cac:Party/cac:AgentParty/cac:PartyIdentification/cbc:ID');
        if ($id === null) {
            return null;
        }

        return (new Client())
            ->setTipoDoc($id->getAttribute('schemeID'))
            ->setNumDoc($id->nodeValue);
    }

    /**
     * Medio de pago (cac:PaymentMeans que no es de la detracción).
     */
    private function getMedioPago(): ?MedioPago
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:PaymentMeans[not(cbc:ID="Detraccion")]');
        if ($node === null) {
            return null;
        }

        return (new MedioPago())
            ->setCodigo($xml->getValue('cbc:PaymentMeansCode', $node))
            ->setAutorizacion($xml->getValue('cbc:PaymentID', $node));
    }

    /**
     * Cargos, descuentos y percepción globales (cac:AllowanceCharge del comprobante).
     *
     * La percepción se informa con cac:PaymentTerms (cbc:ID Percepcion) y un cargo con código del catálogo 53
     * (51, 52 o 53); si ningún cargo tiene esos códigos, se toma el último, como lo escribe greenter/xml.
     */
    private function loadAllowanceCharges(Invoice $invoice): void
    {
        $xml = $this->reader;
        $nodes = iterator_to_array($xml->getNodes('cac:AllowanceCharge'));
        $perceptionTotal = $xml->getNode('cac:PaymentTerms[cbc:ID="Percepcion"]');
        if ($perceptionTotal !== null) {
            $charges = array_filter($nodes, fn (DOMNode $node) => trim((string)$xml->getValue('cbc:ChargeIndicator', $node)) === 'true');
            $perception = null;
            foreach ($charges as $key => $node) {
                if (in_array(trim((string)$xml->getValue('cbc:AllowanceChargeReasonCode', $node)), self::PERCEPTION_CODES, true)) {
                    $perception = $key;
                    break;
                }
            }
            $perception ??= array_key_last($charges);

            $node = null;
            if ($perception !== null) {
                $node = $nodes[$perception];
                unset($nodes[$perception]);
            }
            $invoice->setPerception((new SalePerception())
                ->setCodReg($node !== null ? $xml->getValue('cbc:AllowanceChargeReasonCode', $node) : null)
                ->setPorcentaje($this->getFloat('cbc:MultiplierFactorNumeric', $node))
                ->setMto($this->getFloat('cbc:Amount', $node))
                ->setMtoBase($this->getFloat('cbc:BaseAmount', $node))
                ->setMtoTotal($this->getFloat('cbc:Amount', $perceptionTotal)));
        }

        $invoice->setCargos($this->getCharges($nodes, true))
            ->setDescuentos($this->getCharges($nodes, false));
    }

    /**
     * Detracción del servicio de transporte de carga (tipo de operación 1004) en cac:InvoiceLine/cac:Delivery.
     */
    private function loadTransporteCarga(Invoice $invoice): void
    {
        $xml = $this->reader;
        foreach ($xml->getNodes('cac:InvoiceLine') as $index => $line) {
            $delivery = $xml->getNode('cac:Delivery', $line);
            $detail = $invoice->getDetails()[$index] ?? null;
            if ($delivery !== null && $detail instanceof SaleDetail) {
                $detail->setTransporteCarga($this->getTransporteCarga($delivery));
            }
        }
    }

    private function getTransporteCarga(DOMElement $delivery): TransporteCarga
    {
        $xml = $this->reader;
        $tramos = [];
        foreach ($xml->getNodes('cac:Shipment/cac:Consignment', $delivery) as $consignment) {
            $vehiculos = [];
            foreach ($xml->getNodes('cac:TransportHandlingUnit', $consignment) as $unit) {
                $retorno = $xml->getValue('cac:TransportEquipment/cbc:ReturnabilityIndicator', $unit);
                $vehiculos[] = (new VehiculoTransporte())
                    ->setConfiguracion($xml->getValue('cac:TransportEquipment/cbc:SizeTypeCode', $unit))
                    ->setCargaUtil($this->getFloat('cac:MeasurementDimension[cbc:AttributeID="01"]/cbc:Measure', $unit))
                    ->setCargaEfectiva($this->getFloat('cac:MeasurementDimension[cbc:AttributeID="02"]/cbc:Measure', $unit))
                    ->setValorReferencialTm($this->getFloat('cac:TransportEquipment/cac:Delivery/cac:DeliveryTerms/cbc:Amount', $unit))
                    ->setRetornoVacio($retorno === null ? null : trim($retorno) === 'true');
            }
            $tramos[] = (new TramoTransporte())
                ->setId($xml->getValue('cbc:ID', $consignment))
                ->setUbigeoOrigen($xml->getValue('cac:PlannedPickupTransportEvent/cac:Location/cbc:ID', $consignment))
                ->setUbigeoDestino($xml->getValue('cac:PlannedDeliveryTransportEvent/cac:Location/cbc:ID', $consignment))
                ->setDescripcion($xml->getValue('cbc:CarrierServiceInstructions', $consignment))
                ->setValorCargaEfectiva($this->getFloat('cac:DeliveryTerms/cbc:Amount', $consignment))
                ->setValorCargaNominal($this->getFloat('cbc:DeclaredForCarriageValueAmount', $consignment))
                ->setVehiculos($vehiculos);
        }

        return (new TransporteCarga())
            ->setOrigen($this->getTransportAddress($xml->getNode('cac:Despatch/cac:DespatchAddress', $delivery)))
            ->setDestino($this->getTransportAddress($xml->getNode('cac:DeliveryLocation/cac:Address', $delivery)))
            ->setDetalleViaje($xml->getValue('cac:Despatch/cbc:Instructions', $delivery))
            ->setValorReferencial($this->getFloat('cac:DeliveryTerms[cbc:ID="01"]/cbc:Amount', $delivery))
            ->setValorCargaEfectiva($this->getFloat('cac:DeliveryTerms[cbc:ID="02"]/cbc:Amount', $delivery))
            ->setValorCargaUtil($this->getFloat('cac:DeliveryTerms[cbc:ID="03"]/cbc:Amount', $delivery))
            ->setTramos($tramos !== [] ? $tramos : null);
    }

    private function getTransportAddress(?DOMElement $node): ?Address
    {
        if ($node === null) {
            return null;
        }

        return (new Address())
            ->setUbigueo($this->reader->getValue('cbc:ID', $node))
            ->setDireccion($this->reader->getValue('cac:AddressLine/cbc:Line', $node));
    }
}
