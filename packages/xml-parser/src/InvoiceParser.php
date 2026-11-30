<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 05/10/2017
 * Time: 08:14
 */

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Contrato;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\MedioPago;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;
use Greenter\Model\Sale\TramoTransporte;
use Greenter\Model\Sale\TransporteCarga;
use Greenter\Model\Sale\VehiculoTransporte;
use Greenter\Parser\DocumentParserInterface;

/**
 * Class InvoiceParser.
 * @package Greenter\XmlParser
 */
class InvoiceParser implements DocumentParserInterface
{
    /**
     * @param mixed $value
     * @return DocumentInterface
     */
    public function parse($value): ?DocumentInterface
    {
        $xpt = $this->getXpath($value);
        $inv = new Invoice();
        $docFac = explode('-', $this->defValue($xpt->query('/xt:Invoice/cbc:ID')));
        $inv->setSerie($docFac[0])
            ->setCorrelativo($docFac[1])
            ->setTipoDoc($this->defValue($xpt->query('/xt:Invoice/cbc:InvoiceTypeCode')))
            ->setTipoMoneda($this->defValue($xpt->query('/xt:Invoice/cbc:DocumentCurrencyCode')))
            ->setFechaEmision(new DateTime($this->defValue($xpt->query('/xt:Invoice/cbc:IssueDate'))))
            ->setCompany($this->getCompany($xpt))
            ->setClient($this->getClient($xpt));

        $ublVersion = $this->defValue($xpt->query('/xt:Invoice/cbc:UBLVersionID'));
        if ($ublVersion !== '') {
            $inv->setUblVersion($ublVersion);
        }

        $extensions = $xpt->query('/xt:Invoice/ext:UBLExtensions')->item(0);
        $additional = $xpt->query('//sac:AdditionalInformation', $extensions)->item(0);
        $this->loadTotals($inv, $xpt, $additional);
        $this->loadTributos($inv, $xpt);
        $monetaryTotal = $xpt->query('/xt:Invoice/cac:LegalMonetaryTotal')->item(0);
        $inv->setTipoOperacion($this->defValue($xpt->query('sac:SUNATTransaction/cbc:ID', $additional)))
            ->setSumDsctoGlobal((float)$this->defValue($xpt->query('cbc:AllowanceTotalAmount', $monetaryTotal), '0'))
            ->setTotalAnticipos((float)$this->defValue($xpt->query('cbc:PrepaidAmount', $monetaryTotal), '0'))
            ->setAnticipos(iterator_to_array($this->getPrepayments($xpt)))
            ->setMtoOtrosTributos((float)$this->defValue($xpt->query('cbc:ChargeTotalAmount', $monetaryTotal), '0'))
            ->setMtoImpVenta((float)$this->defValue($xpt->query('cbc:PayableAmount', $monetaryTotal), '0'))
            ->setDetails(iterator_to_array($this->getDetails($xpt)))
            ->setLegends(iterator_to_array($this->getLegends($xpt, $additional)));
        $this->loadExtras($xpt, $inv);
        $this->loadContrato($xpt, $inv);

        return $inv;
    }

    private function getXpath($value)
    {
        $doc = $value;
        if (!($value instanceof DOMDocument)) {
            $doc = new DOMDocument();
            @$doc->loadXML($value);
        }

        $rootNamespace = $doc->documentElement->namespaceURI;
        $xpt = new DOMXPath($doc);
        $xpt->registerNamespace('xt', $rootNamespace);

        return $xpt;
    }

    private function defValue(DOMNodeList $nodeList, string $default = '')
    {
        if ($nodeList->length == 0) {
            return $default;
        }

        return $nodeList->item(0)->nodeValue;
    }

    private function defNodeAttribute(DOMNodeList $nodeList, string $attribute, string $default = '')
    {
        if ($nodeList->length == 0) {
            return $default;
        }

        $node = $nodeList->item(0);
        if (!$node instanceof DOMElement) {
            return $default;
        }

        return $node->getAttribute($attribute);
    }

    private function loadTotals(Invoice $inv, DOMXPath $xpt, ?DOMNode $node = null)
    {
        if (empty($node)) {
            return;
        }

        $totals = $xpt->query('sac:AdditionalMonetaryTotal', $node);
        foreach ($totals as $total) {
            /**@var $total DOMElement*/
            $id = trim($this->defValue($xpt->query('cbc:ID', $total)));
            $val = (float)$this->defValue($xpt->query('cbc:PayableAmount', $total), '0');
            switch ($id) {
                case '1001':
                    $inv->setMtoOperGravadas($val);
                    break;
                case '1002':
                    $inv->setMtoOperInafectas($val);
                    break;
                case '1003':
                    $inv->setMtoOperExoneradas($val);
                    break;
                case '1004':
                    $inv->setMtoOperGratuitas($val);
                    break;
                case '2001':
                    $inv->setPerception((new SalePerception())
                        ->setCodReg($this->defNodeAttribute($xpt->query('cbc:ID', $total), 'schemeID'))
                        ->setMto($val)
                        ->setMtoBase((float)$this->defValue($xpt->query('sac:ReferenceAmount', $total), '0'))
                        ->setMtoTotal((float)$this->defValue($xpt->query('sac:TotalAmount', $total), '0')));
                    break;
                case '2003':
                    $inv->setDetraccion((new Detraction())
                        ->setMount($val)
                        ->setPercent((float)$this->defValue($xpt->query('cbc:Percent', $total), '0'))
                        ->setValueRef((float)$this->defValue($xpt->query('sac:ReferenceAmount', $total), '0')));
                    break;
                case '2005':
                    $inv->setMtoDescuentos($val);
                    break;
            }
        }
    }

    private function loadTributos(Invoice $inv, DOMXPath $xpt)
    {
        $taxs = $xpt->query('/xt:Invoice/cac:TaxTotal');
        foreach ($taxs as $tax) {
            $name = $this->defValue($xpt->query('cac:TaxSubtotal/cac:TaxCategory/cac:TaxScheme/cbc:Name', $tax));
            $val = (float)$this->defValue($xpt->query('cbc:TaxAmount', $tax), '0');
            switch ($name) {
                case 'IGV':
                    $inv->setMtoIGV($val);
                    break;
                case 'ISC':
                    $inv->setMtoISC($val);
                    break;
                case 'OTROS':
                    $inv->setSumOtrosCargos($val);
                    break;
            }
        }
    }

    private function getPrepayments(DOMXPath $xpt)
    {
        $nodes = $xpt->query('/xt:Invoice/cac:PrepaidPayment');
        if ($nodes->length == 0) {
            return;
        }
        foreach ($nodes as $node) {
            yield (new Prepayment())
                ->setTotal((float)$this->defValue($xpt->query('cbc:PaidAmount', $node), '0'))
                ->setTipoDocRel($this->defNodeAttribute($xpt->query('cbc:ID', $node), 'schemeID'))
                ->setNroDocRel($this->defValue($xpt->query('cbc:ID', $node)));
        }
    }

    private function getLegends(DOMXPath $xpt, ?DOMNode $node = null)
    {
        if (empty($node)) {
            return;
        }

        $legends = $xpt->query('sac:AdditionalProperty', $node);
        foreach ($legends as $legend) {
            /**@var $legend DOMElement*/
            yield (new Legend())
                ->setCode($this->defValue($xpt->query('cbc:ID', $legend)))
                ->setValue($this->defValue($xpt->query('cbc:Value', $legend)));
        }
    }

    private function getClient(DOMXPath $xp)
    {
        $node = $xp->query('/xt:Invoice/cac:AccountingCustomerParty')->item(0);

        $cl = new Client();
        $cl->setNumDoc($this->defValue($xp->query('cbc:CustomerAssignedAccountID', $node)))
            ->setTipoDoc($this->defValue($xp->query('cbc:AdditionalAccountID', $node)))
            ->setRznSocial($this->defValue($xp->query('cac:Party/cac:PartyLegalEntity/cbc:RegistrationName', $node)))
            ->setAddress($this->getAddress($xp, $node));

        return $cl;
    }

    private function getCompany(DOMXPath $xp)
    {
        $node = $xp->query('/xt:Invoice/cac:AccountingSupplierParty')->item(0);

        $cl = new Company();
        $cl->setRuc($this->defValue($xp->query('cbc:CustomerAssignedAccountID', $node)))
            ->setNombreComercial($this->defValue($xp->query('cac:Party/cac:PartyName/cbc:Name', $node)))
            ->setRazonSocial($this->defValue($xp->query('cac:Party/cac:PartyLegalEntity/cbc:RegistrationName', $node)))
            ->setAddress($this->getAddress($xp, $node));

        return $cl;
    }

    /**
     * El contrato de colaboración empresarial (cac:ContractDocumentReference) y
     * los otros participantes asociados a la transacción (cac:ShareholderParty
     * del adquirente).
     */
    private function loadContrato(DOMXPath $xpt, Invoice $inv)
    {
        $node = $xpt->query('/xt:Invoice/cac:ContractDocumentReference')->item(0);
        if ($node !== null) {
            $descripcion = $this->defValue($xpt->query('cbc:DocumentDescription', $node));
            $porcentaje = $this->defValue($xpt->query('cac:IssuerParty/cac:PartyLegalEntity/cac:ShareholderParty/cbc:PartecipationPercent', $node));
            $inv->setContrato((new Contrato())
                ->setNumero($this->defValue($xpt->query('cbc:ID', $node)))
                ->setTipo($this->defValue($xpt->query('cbc:DocumentTypeCode', $node)))
                ->setDescripcion($descripcion === '' ? null : $descripcion)
                ->setPorcentaje($porcentaje === '' ? null : (float) $porcentaje));
        }

        $participantes = [];
        foreach ($xpt->query('/xt:Invoice/cac:AccountingCustomerParty/cac:Party/cac:PartyLegalEntity/cac:ShareholderParty/cac:Party') as $party) {
            $participantes[] = (new Client())
                ->setTipoDoc($this->defNodeAttribute($xpt->query('cac:PartyIdentification/cbc:ID', $party), 'schemeID'))
                ->setNumDoc($this->defValue($xpt->query('cac:PartyIdentification/cbc:ID', $party)))
                ->setRznSocial($this->defValue($xpt->query('cac:PartyLegalEntity/cbc:RegistrationName', $party)));
        }
        if ($participantes !== []) {
            $inv->setParticipantes($participantes);
        }
    }

    private function loadExtras(DOMXPath $xpt, Invoice $inv)
    {
        $inv->setCompra($this->defValue($xpt->query('/xt:Invoice/cac:OrderReference/cbc:ID')));
        $fecVen = $this->defValue($xpt->query('/xt:Invoice/cac:PaymentMeans/cbc:PaymentDueDate'));
        if (!empty($fecVen)) {
            $inv->setFecVencimiento(new DateTime($fecVen));
        }

        $inv->setGuias(iterator_to_array($this->getGuias($xpt)));

        $incoterm = $this->defValue($xpt->query('/xt:Invoice/cac:DeliveryTerms/cbc:ID'));
        if ($incoterm !== '') {
            $inv->setIncoterm($incoterm);
        }

        // El agente de ventas y el medio de pago con su número de autorización (tipo de operación 0302).
        $agente = $xpt->query('/xt:Invoice/cac:AccountingSupplierParty/cac:Party/cac:AgentParty/cac:PartyIdentification/cbc:ID');
        if ($agente->length > 0) {
            $inv->setAgenteVentas((new Client())
                ->setTipoDoc($this->defNodeAttribute($agente, 'schemeID'))
                ->setNumDoc($this->defValue($agente)));
        }
        $medio = $xpt->query('/xt:Invoice/cac:PaymentMeans[cbc:PaymentID]')->item(0);
        if ($medio !== null) {
            $inv->setMedioPago((new MedioPago())
                ->setCodigo($this->defValue($xpt->query('cbc:PaymentMeansCode', $medio)))
                ->setAutorizacion($this->defValue($xpt->query('cbc:PaymentID', $medio))));
        }
    }

    private function getGuias(DOMXPath $xpt)
    {
        $guias = $xpt->query('/xt:Invoice/cac:DespatchDocumentReference');
        if ($guias->length == 0) {
            return;
        }

        foreach ($guias as $guia) {
            $item = new Document();
            $item->setTipoDoc($this->defValue($xpt->query('cbc:DocumentTypeCode', $guia)));
            $item->setNroDoc($this->defValue($xpt->query('cbc:ID', $guia)));

            yield $item;
        }
    }

    /**
     * @param DOMXPath $xp
     * @param DOMNode $node
     * @return Address|null
     */
    private function getAddress(DOMXPath $xp, $node)
    {
        $nAd = $xp->query('cac:Party/cac:PostalAddress', $node);
        if ($nAd->length > 0) {
            $address = $nAd->item(0);

            return (new Address())
                ->setDireccion($this->defValue($xp->query('cbc:StreetName', $address)))
                ->setDepartamento($this->defValue($xp->query('cbc:CityName', $address)))
                ->setProvincia($this->defValue($xp->query('cbc:CountrySubentity', $address)))
                ->setDistrito($this->defValue($xp->query('cbc:District', $address)))
                ->setUbigueo($this->defValue($xp->query('cbc:ID', $address)));
        }

        return null;
    }

    private function getDetails(DOMXPath $xpt)
    {
        $nodes = $xpt->query('/xt:Invoice/cac:InvoiceLine');

        foreach ($nodes as $node) {
            $det = new SaleDetail();
            $det->setCantidad((float)$this->defValue($xpt->query('cbc:InvoicedQuantity', $node), '0'))
                ->setUnidad($this->defNodeAttribute($xpt->query('cbc:InvoicedQuantity', $node), 'unitCode'))
                ->setMtoValorVenta((float)$this->defValue($xpt->query('cbc:LineExtensionAmount', $node)))
                ->setMtoValorUnitario((float)$this->defValue($xpt->query('cac:Price/cbc:PriceAmount', $node)))
                ->setDescripcion($this->defValue($xpt->query('cac:Item/cbc:Description', $node)))
                ->setCodProducto($this->defValue($xpt->query('cac:Item/cac:SellersItemIdentification/cbc:ID', $node)))
                ->setCodProdSunat($this->defValue($xpt->query('cac:Item/cac:CommodityClassification/cbc:ItemClassificationCode', $node)));

            $this->loadTaxDetail($det, $xpt, $node);
            $this->loadDescuentosDetail($det, $xpt, $node);
            $this->loadPricesDetail($det, $xpt, $node);
            $this->loadTransporteCarga($det, $xpt, $node);

            yield $det;
        }
    }

    /**
     * Detracción del servicio de transporte de carga (tipo de operación 1004):
     * campos 113 a 128 de «Factura2_0», en /Invoice/cac:InvoiceLine/cac:Delivery.
     */
    private function loadTransporteCarga(SaleDetail $detail, DOMXPath $xpt, DOMNode $detailNode)
    {
        $delivery = $xpt->query('cac:Delivery', $detailNode)->item(0);
        if ($delivery === null) {
            return;
        }
        $direccion = function (string $path) use ($xpt, $delivery) {
            $node = $xpt->query($path, $delivery)->item(0);

            return $node === null ? null : (new Address())
                ->setUbigueo($this->defValue($xpt->query('cbc:ID', $node)))
                ->setDireccion($this->defValue($xpt->query('cac:AddressLine/cbc:Line', $node)));
        };
        $tramos = [];
        foreach ($xpt->query('cac:Shipment/cac:Consignment', $delivery) as $consignment) {
            $vehiculos = [];
            foreach ($xpt->query('cac:TransportHandlingUnit', $consignment) as $unit) {
                $retorno = $this->defValue($xpt->query('cac:TransportEquipment/cbc:ReturnabilityIndicator', $unit));
                $vehiculos[] = (new VehiculoTransporte())
                    ->setConfiguracion($this->nullableValue($xpt->query('cac:TransportEquipment/cbc:SizeTypeCode', $unit)))
                    ->setCargaUtil($this->nullableFloat($xpt->query('cac:MeasurementDimension[cbc:AttributeID="01"]/cbc:Measure', $unit)))
                    ->setCargaEfectiva($this->nullableFloat($xpt->query('cac:MeasurementDimension[cbc:AttributeID="02"]/cbc:Measure', $unit)))
                    ->setValorReferencialTm($this->nullableFloat($xpt->query('cac:TransportEquipment/cac:Delivery/cac:DeliveryTerms/cbc:Amount', $unit)))
                    ->setRetornoVacio($retorno === '' ? null : trim($retorno) === 'true');
            }
            $tramos[] = (new TramoTransporte())
                ->setId($this->nullableValue($xpt->query('cbc:ID', $consignment)))
                ->setUbigeoOrigen($this->nullableValue($xpt->query('cac:PlannedPickupTransportEvent/cac:Location/cbc:ID', $consignment)))
                ->setUbigeoDestino($this->nullableValue($xpt->query('cac:PlannedDeliveryTransportEvent/cac:Location/cbc:ID', $consignment)))
                ->setDescripcion($this->nullableValue($xpt->query('cbc:CarrierServiceInstructions', $consignment)))
                ->setValorCargaEfectiva($this->nullableFloat($xpt->query('cac:DeliveryTerms/cbc:Amount', $consignment)))
                ->setValorCargaNominal($this->nullableFloat($xpt->query('cbc:DeclaredForCarriageValueAmount', $consignment)))
                ->setVehiculos($vehiculos);
        }

        $detail->setTransporteCarga((new TransporteCarga())
            ->setOrigen($direccion('cac:Despatch/cac:DespatchAddress'))
            ->setDestino($direccion('cac:DeliveryLocation/cac:Address'))
            ->setDetalleViaje($this->nullableValue($xpt->query('cac:Despatch/cbc:Instructions', $delivery)))
            ->setValorReferencial($this->nullableFloat($xpt->query('cac:DeliveryTerms[cbc:ID="01"]/cbc:Amount', $delivery)))
            ->setValorCargaEfectiva($this->nullableFloat($xpt->query('cac:DeliveryTerms[cbc:ID="02"]/cbc:Amount', $delivery)))
            ->setValorCargaUtil($this->nullableFloat($xpt->query('cac:DeliveryTerms[cbc:ID="03"]/cbc:Amount', $delivery)))
            ->setTramos($tramos));
    }

    private function nullableValue(DOMNodeList $nodeList): ?string
    {
        $value = $this->defValue($nodeList);

        return $value === '' ? null : $value;
    }

    private function nullableFloat(DOMNodeList $nodeList): ?float
    {
        $value = $this->defValue($nodeList);

        return $value === '' ? null : (float) $value;
    }

    private function loadTaxDetail(SaleDetail $detail, DOMXPath $xpt, DOMNode $detailNode)
    {
        $taxs = $xpt->query('cac:TaxTotal', $detailNode);
        foreach ($taxs as $tax) {
            $name = $this->defValue($xpt->query('cac:TaxSubtotal/cac:TaxCategory/cac:TaxScheme/cbc:Name', $tax));
            $val = (float)$this->defValue($xpt->query('cbc:TaxAmount', $tax), '0');
            switch ($name) {
                case 'IGV':
                    $detail->setIgv($val)
                           ->setTipAfeIgv($this->defValue($xpt->query('cac:TaxSubtotal/cac:TaxCategory/cbc:TaxExemptionReasonCode', $tax)));
                    break;
                case 'ISC':
                    $detail->setIsc($val)
                           ->setTipSisIsc($this->defValue($xpt->query('cac:TaxSubtotal/cac:TaxCategory/cbc:TierRange', $tax)));
                    break;
            }
        }
    }

    private function loadDescuentosDetail(SaleDetail $detail, DOMXPath $xpt, DOMNode $detailNode)
    {
        $descs = $xpt->query('cac:AllowanceCharge', $detailNode);
        foreach ($descs as $desc) {
            $charge = $this->defValue($xpt->query('cbc:ChargeIndicator', $desc));
            $charge = trim($charge);
            if ($charge == 'false') {
                $val = (float)$this->defValue($xpt->query('cbc:Amount', $desc), '0');
                $detail->setDescuento($val);
            }
        }
    }

    private function loadPricesDetail(SaleDetail $detail, DOMXPath $xpt, DOMNode $detailNode)
    {
        $prices = $xpt->query('cac:PricingReference', $detailNode);
        foreach ($prices as $price) {
            $code = $this->defValue($xpt->query('cac:AlternativeConditionPrice/cbc:PriceTypeCode', $price));
            $value = (float)$this->defValue($xpt->query('cac:AlternativeConditionPrice/cbc:PriceAmount', $price), '0');
            $code = trim($code);

            switch ($code) {
                case '01':
                    $detail->setMtoPrecioUnitario($value);
                    break;
                case '02':
                    $detail->setMtoValorGratuito($value);
                    break;
            }
        }
    }
}
