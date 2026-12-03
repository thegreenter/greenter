<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use DOMElement;
use DOMNode;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\BaseSale;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Contrato;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\PaymentTerms;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\TimeZonePe;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Lectura común de la factura, boleta y notas UBL 2.1 (cbc:CustomizationID 2.0).
 *
 * Lee los campos que generan las plantillas 2.1 de greenter/xml. Las fechas se interpretan en la hora de Perú
 * (America/Lima), como las escribe greenter/xml.
 *
 * @internal
 */
abstract class AbstractSaleParser implements DocumentParserInterface
{
    use XmlLoaderTrait;

    /**
     * Única versión UBL soportada (cbc:UBLVersionID).
     */
    public const UBL_VERSION = '2.1';

    private const CUOTA_PREFIX = 'Cuota';

    protected XPathReader $reader;

    /**
     * @param mixed    $value
     * @param string[] $roots Elementos raíz aceptados
     *
     * @throws XmlParserException Si el contenido no es un XML válido, no es el comprobante esperado o no es UBL 2.1
     */
    protected function loadReader($value, array $roots): XPathReader
    {
        $this->reader = $this->load($value);
        $root = $this->reader->getRoot();
        if ($root === null || !in_array($root->localName, $roots, true)) {
            throw new XmlParserException(sprintf('Se esperaba un comprobante %s.', implode(' o ', $roots)));
        }

        $version = $this->reader->getValue('cbc:UBLVersionID');
        if ($version === null || trim($version) !== self::UBL_VERSION) {
            throw new XmlParserException(sprintf(
                'Versión UBL no soportada (%s): solo se soporta UBL %s.',
                $version === null ? 'sin cbc:UBLVersionID' : trim($version),
                self::UBL_VERSION
            ));
        }

        return $this->reader;
    }

    /**
     * Campos comunes del comprobante.
     */
    protected function loadSale(BaseSale $sale, string $lineName, string $quantityName): void
    {
        $xml = $this->reader;
        [$serie, $correlativo] = array_pad(explode('-', (string)$xml->getValue('cbc:ID'), 2), 2, null);

        $sale->setUblVersion(self::UBL_VERSION)
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($this->getDate('cbc:IssueDate', null, 'cbc:IssueTime'))
            ->setTipoMoneda($xml->getValue('cbc:DocumentCurrencyCode'))
            ->setLegends($this->getLegends())
            ->setCompra($xml->getValue('cac:OrderReference/cbc:ID'))
            ->setGuias($this->getDocuments('cac:DespatchDocumentReference'))
            ->setRelDocs($this->getDocuments('cac:AdditionalDocumentReference[not(cbc:DocumentStatusCode)]'))
            ->setCompany($this->getCompany())
            ->setClient($this->getCustomer())
            ->setParticipantes($this->getParticipantes())
            ->setContrato($this->getContrato())
            ->setFormaPago($this->getFormaPago())
            ->setCuotas($this->getCuotas())
            ->setDetails($this->getDetails($lineName, $quantityName));

        $this->loadTaxTotal($sale);
    }

    /**
     * Totales del comprobante (cac:LegalMonetaryTotal o cac:RequestedMonetaryTotal) comunes a todos los tipos.
     */
    protected function loadMonetaryTotal(BaseSale $sale, ?DOMElement $total): void
    {
        if ($total === null) {
            return;
        }

        $sale->setSumOtrosCargos($this->getFloat('cbc:ChargeTotalAmount', $total))
            ->setRedondeo($this->getFloat('cbc:PayableRoundingAmount', $total))
            ->setMtoImpVenta($this->getFloat('cbc:PayableAmount', $total));
    }

    /**
     * Detracción (cac:PaymentMeans y cac:PaymentTerms con cbc:ID Detraccion).
     */
    protected function getDetraccion(): ?Detraction
    {
        $xml = $this->reader;
        $means = $xml->getNode('cac:PaymentMeans[cbc:ID="Detraccion"]');
        $terms = $xml->getNode('cac:PaymentTerms[cbc:ID="Detraccion"]');
        if ($means === null && $terms === null) {
            return null;
        }

        return (new Detraction())
            ->setCodMedioPago($means !== null ? $xml->getValue('cbc:PaymentMeansCode', $means) : null)
            ->setCtaBanco($means !== null ? $xml->getValue('cac:PayeeFinancialAccount/cbc:ID', $means) : null)
            ->setCodBienDetraccion($terms !== null ? $xml->getValue('cbc:PaymentMeansID', $terms) : null)
            ->setPercent($this->getFloat('cbc:PaymentPercent', $terms))
            ->setMount($this->getFloat('cbc:Amount', $terms));
    }

    /**
     * Dirección con ubigeo (cac:RegistrationAddress o cac:Address).
     */
    protected function getAddress(?DOMElement $node): ?Address
    {
        if ($node === null) {
            return null;
        }

        $xml = $this->reader;
        $address = (new Address())
            ->setUbigueo($xml->getValue('cbc:ID', $node))
            ->setUrbanizacion($xml->getValue('cbc:CitySubdivisionName', $node))
            ->setProvincia($xml->getValue('cbc:CityName', $node))
            ->setDepartamento($xml->getValue('cbc:CountrySubentity', $node))
            ->setDistrito($xml->getValue('cbc:District', $node))
            ->setDireccion($xml->getValue('cac:AddressLine/cbc:Line', $node));

        $codLocal = $xml->getValue('cbc:AddressTypeCode', $node);
        if ($codLocal !== null) {
            $address->setCodLocal($codLocal);
        }
        $country = $xml->getValue('cac:Country/cbc:IdentificationCode', $node);
        if ($country !== null) {
            $address->setCodigoPais($country);
        }

        return $address;
    }

    /**
     * Cliente con documento (cbc:ID@schemeID), razón social, dirección y contacto: adquirente y vendedor.
     */
    protected function getParty(?DOMElement $party): ?Client
    {
        if ($party === null) {
            return null;
        }

        $xml = $this->reader;
        $id = $xml->getNode('cac:PartyIdentification/cbc:ID', $party);

        return (new Client())
            ->setTipoDoc($id !== null ? $id->getAttribute('schemeID') : null)
            ->setNumDoc($id !== null ? $id->nodeValue : null)
            ->setRznSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setAddress($this->getAddress($xml->getNode('cac:PartyLegalEntity/cac:RegistrationAddress', $party)))
            ->setTelephone($xml->getValue('cac:Contact/cbc:Telephone', $party))
            ->setEmail($xml->getValue('cac:Contact/cbc:ElectronicMail', $party));
    }

    /**
     * Cargos (ChargeIndicator true) o descuentos (false) de cac:AllowanceCharge.
     *
     * @param iterable<DOMNode> $nodes
     *
     * @return Charge[]|null
     */
    protected function getCharges(iterable $nodes, bool $charge): ?array
    {
        $xml = $this->reader;
        $items = [];
        foreach ($nodes as $node) {
            if ((trim((string)$xml->getValue('cbc:ChargeIndicator', $node)) === 'true') !== $charge) {
                continue;
            }

            $items[] = (new Charge())
                ->setCodTipo($xml->getValue('cbc:AllowanceChargeReasonCode', $node))
                ->setFactor($this->getFloat('cbc:MultiplierFactorNumeric', $node))
                ->setMonto($this->getFloat('cbc:Amount', $node))
                ->setMontoBase($this->getFloat('cbc:BaseAmount', $node));
        }

        return $items !== [] ? $items : null;
    }

    /**
     * Línea del comprobante: campos comunes a factura y notas.
     */
    protected function createDetail(DOMElement $line, string $quantityName): SaleDetail
    {
        $xml = $this->reader;
        $quantity = $xml->getNode('cbc:'.$quantityName, $line);
        $item = $xml->getNode('cac:Item', $line);

        $detail = (new SaleDetail())
            ->setCantidad($quantity !== null ? (float)$quantity->nodeValue : null)
            ->setUnidad($quantity !== null ? $quantity->getAttribute('unitCode') : null)
            ->setMtoValorVenta($this->getFloat('cbc:LineExtensionAmount', $line))
            ->setMtoValorUnitario($this->getFloat('cac:Price/cbc:PriceAmount', $line))
            ->setDescripcion($xml->getValue('cbc:Description', $item))
            ->setCodProducto($xml->getValue('cac:SellersItemIdentification/cbc:ID', $item))
            ->setCodProdGS1($xml->getValue('cac:StandardItemIdentification/cbc:ID', $item))
            ->setCodProdSunat($xml->getValue('cac:CommodityClassification/cbc:ItemClassificationCode', $item))
            ->setAtributos($this->getAttributes($item));

        $charges = $xml->getNodes('cac:AllowanceCharge', $line);
        $detail->setCargos($this->getCharges($charges, true))
            ->setDescuentos($this->getCharges($charges, false));

        foreach ($xml->getNodes('cac:PricingReference/cac:AlternativeConditionPrice', $line) as $price) {
            $value = $this->getFloat('cbc:PriceAmount', $price);
            switch (trim((string)$xml->getValue('cbc:PriceTypeCode', $price))) {
                case '01':
                    $detail->setMtoPrecioUnitario($value);
                    break;
                case '02':
                    $detail->setMtoValorGratuito($value);
                    break;
            }
        }

        $this->loadLineTaxes($detail, $line);

        return $detail;
    }

    protected function getDate(string $query, ?DOMNode $context = null, ?string $timeQuery = null): ?DateTime
    {
        $date = $this->reader->getValue($query, $context);
        if ($date === null || trim($date) === '') {
            return null;
        }

        $time = $timeQuery !== null ? $this->reader->getValue($timeQuery, $context) : null;

        return new DateTime($time ? trim($date).' '.trim($time) : trim($date), new DateTimeZone(TimeZonePe::DEFAULT));
    }

    protected function getFloat(string $query, ?DOMNode $context): ?float
    {
        if ($context === null) {
            return null;
        }

        $value = $this->reader->getValue($query, $context);

        return $value !== null && trim($value) !== '' ? (float)$value : null;
    }

    /**
     * @return Legend[]|null
     */
    private function getLegends(): ?array
    {
        $legends = [];
        foreach ($this->reader->getNodes('cbc:Note[@languageLocaleID]') as $note) {
            /** @var DOMElement $note */
            $legends[] = (new Legend())
                ->setCode($note->getAttribute('languageLocaleID'))
                ->setValue($note->nodeValue);
        }

        return $legends !== [] ? $legends : null;
    }

    /**
     * @return Document[]|null
     */
    private function getDocuments(string $query): ?array
    {
        $xml = $this->reader;
        $docs = [];
        foreach ($xml->getNodes($query) as $node) {
            $docs[] = (new Document())
                ->setTipoDoc($xml->getValue('cbc:DocumentTypeCode', $node))
                ->setNroDoc($xml->getValue('cbc:ID', $node));
        }

        return $docs !== [] ? $docs : null;
    }

    private function getCompany(): Company
    {
        $xml = $this->reader;
        $party = $xml->getNode('cac:AccountingSupplierParty/cac:Party');

        return (new Company())
            ->setRuc($xml->getValue('cac:PartyIdentification/cbc:ID', $party))
            ->setNombreComercial($xml->getValue('cac:PartyName/cbc:Name', $party))
            ->setRazonSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setAddress($this->getAddress($party !== null ? $xml->getNode('cac:PartyLegalEntity/cac:RegistrationAddress', $party) : null))
            ->setTelephone($xml->getValue('cac:Contact/cbc:Telephone', $party))
            ->setEmail($xml->getValue('cac:Contact/cbc:ElectronicMail', $party));
    }

    private function getCustomer(): ?Client
    {
        return $this->getParty($this->reader->getNode('cac:AccountingCustomerParty/cac:Party'));
    }

    /**
     * Otros participantes asociados a la transacción (cac:ShareholderParty del adquirente).
     *
     * @return Client[]|null
     */
    private function getParticipantes(): ?array
    {
        $xml = $this->reader;
        $participantes = [];
        foreach ($xml->getNodes('cac:AccountingCustomerParty/cac:Party/cac:PartyLegalEntity/cac:ShareholderParty/cac:Party') as $party) {
            $id = $xml->getNode('cac:PartyIdentification/cbc:ID', $party);
            $participantes[] = (new Client())
                ->setTipoDoc($id !== null ? $id->getAttribute('schemeID') : null)
                ->setNumDoc($id !== null ? $id->nodeValue : null)
                ->setRznSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party));
        }

        return $participantes !== [] ? $participantes : null;
    }

    /**
     * Contrato de colaboración empresarial (cac:ContractDocumentReference).
     */
    private function getContrato(): ?Contrato
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:ContractDocumentReference');
        if ($node === null) {
            return null;
        }

        return (new Contrato())
            ->setNumero($xml->getValue('cbc:ID', $node))
            ->setTipo($xml->getValue('cbc:DocumentTypeCode', $node))
            ->setDescripcion($xml->getValue('cbc:DocumentDescription', $node))
            ->setPorcentaje($this->getFloat('cac:IssuerParty/cac:PartyLegalEntity/cac:ShareholderParty/cbc:PartecipationPercent', $node));
    }

    /**
     * Forma de pago (cac:PaymentTerms con cbc:ID FormaPago, sin las cuotas).
     */
    private function getFormaPago(): ?PaymentTerms
    {
        foreach ($this->reader->getNodes('cac:PaymentTerms[cbc:ID="FormaPago"]') as $node) {
            $tipo = (string)$this->reader->getValue('cbc:PaymentMeansID', $node);
            if (strpos($tipo, self::CUOTA_PREFIX) === 0) {
                continue;
            }
            $amount = $this->reader->getNode('cbc:Amount', $node);

            return (new PaymentTerms())
                ->setTipo($tipo)
                ->setMonto($amount !== null ? (float)$amount->nodeValue : null)
                ->setMoneda($amount !== null ? $amount->getAttribute('currencyID') : null);
        }

        return null;
    }

    /**
     * Cuotas del pago al crédito (cbc:PaymentMeansID Cuota001, Cuota002...).
     *
     * @return Cuota[]|null
     */
    private function getCuotas(): ?array
    {
        $xml = $this->reader;
        $cuotas = [];
        foreach ($xml->getNodes('cac:PaymentTerms[cbc:ID="FormaPago"][starts-with(cbc:PaymentMeansID, "'.self::CUOTA_PREFIX.'")]') as $node) {
            $amount = $xml->getNode('cbc:Amount', $node);
            $cuotas[] = (new Cuota())
                ->setMonto($amount !== null ? (float)$amount->nodeValue : null)
                ->setMoneda($amount !== null ? $amount->getAttribute('currencyID') : null)
                ->setFechaPago($this->getDate('cbc:PaymentDueDate', $node));
        }

        return $cuotas !== [] ? $cuotas : null;
    }

    /**
     * Subtotales por tributo (catálogo 05) del comprobante.
     */
    private function loadTaxTotal(BaseSale $sale): void
    {
        $xml = $this->reader;
        $total = $xml->getNode('cac:TaxTotal');
        if ($total === null) {
            return;
        }

        $sale->setTotalImpuestos($this->getFloat('cbc:TaxAmount', $total));
        foreach ($xml->getNodes('cac:TaxSubtotal', $total) as $subtotal) {
            $base = $this->getFloat('cbc:TaxableAmount', $subtotal);
            $amount = $this->getFloat('cbc:TaxAmount', $subtotal);
            switch (trim((string)$xml->getValue('cac:TaxCategory/cac:TaxScheme/cbc:ID', $subtotal))) {
                case '1000':
                    $sale->setMtoOperGravadas($base)->setMtoIGV($amount);
                    break;
                case '1016':
                    $sale->setMtoBaseIvap($base)->setMtoIvap($amount);
                    break;
                case '2000':
                    $sale->setMtoBaseIsc($base)->setMtoISC($amount);
                    break;
                case '7152':
                    $sale->setIcbper($amount);
                    break;
                case '9995':
                    $sale->setMtoOperExportacion($base);
                    break;
                case '9996':
                    $sale->setMtoOperGratuitas($base)->setMtoIGVGratuitas($amount);
                    break;
                case '9997':
                    $sale->setMtoOperExoneradas($base);
                    break;
                case '9998':
                    $sale->setMtoOperInafectas($base);
                    break;
                case '9999':
                    $sale->setMtoBaseOth($base)->setMtoOtrosTributos($amount);
                    break;
            }
        }
    }

    /**
     * @return SaleDetail[]
     */
    private function getDetails(string $lineName, string $quantityName): array
    {
        $details = [];
        foreach ($this->reader->getNodes('cac:'.$lineName) as $line) {
            /** @var DOMElement $line */
            $details[] = $this->createDetail($line, $quantityName);
        }

        return $details;
    }

    /**
     * Tributos de la línea: IGV/IVAP/exonerado/inafecto/gratuito/exportación (con cbc:TaxExemptionReasonCode),
     * ISC, ICBPER y otros tributos.
     */
    private function loadLineTaxes(SaleDetail $detail, DOMElement $line): void
    {
        $xml = $this->reader;
        $total = $xml->getNode('cac:TaxTotal', $line);
        if ($total === null) {
            return;
        }

        $detail->setTotalImpuestos($this->getFloat('cbc:TaxAmount', $total));
        foreach ($xml->getNodes('cac:TaxSubtotal', $total) as $subtotal) {
            $base = $this->getFloat('cbc:TaxableAmount', $subtotal);
            $amount = $this->getFloat('cbc:TaxAmount', $subtotal);
            $category = $xml->getNode('cac:TaxCategory', $subtotal);
            $percent = $this->getFloat('cbc:Percent', $category);
            $afectacion = $xml->getValue('cbc:TaxExemptionReasonCode', $category);
            if ($afectacion !== null) {
                $detail->setMtoBaseIgv($base)
                    ->setIgv($amount)
                    ->setPorcentajeIgv($percent)
                    ->setTipAfeIgv($afectacion);
                continue;
            }

            switch (trim((string)$xml->getValue('cac:TaxScheme/cbc:ID', $category))) {
                case '2000':
                    $detail->setMtoBaseIsc($base)
                        ->setIsc($amount)
                        ->setPorcentajeIsc($percent)
                        ->setTipSisIsc($xml->getValue('cbc:TierRange', $category));
                    break;
                case '7152':
                    $detail->setIcbper($amount)
                        ->setFactorIcbper($this->getFloat('cbc:PerUnitAmount', $category));
                    break;
                case '9999':
                    $detail->setMtoBaseOth($base)
                        ->setOtroTributo($amount)
                        ->setPorcentajeOth($percent);
                    break;
            }
        }
    }

    /**
     * Propiedades adicionales del ítem (cac:AdditionalItemProperty).
     *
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
            $quantity = $xml->getNode('cbc:ValueQuantity', $node);
            $period = $xml->getNode('cac:UsabilityPeriod', $node);
            $duration = $period !== null ? $xml->getValue('cbc:DurationMeasure', $period) : null;
            $attributes[] = (new DetailAttribute())
                ->setName($xml->getValue('cbc:Name', $node))
                ->setCode($xml->getValue('cbc:NameCode', $node))
                ->setValue($xml->getValue('cbc:Value', $node))
                ->setCantidad($quantity !== null ? (float)$quantity->nodeValue : null)
                ->setUnidad($quantity !== null && $quantity->hasAttribute('unitCode') ? $quantity->getAttribute('unitCode') : null)
                ->setFecInicio($period !== null ? $this->getDate('cbc:StartDate', $period) : null)
                ->setHoraInicio($period !== null ? $this->getDate('cbc:StartTime', $period) : null)
                ->setFecFin($period !== null ? $this->getDate('cbc:EndDate', $period) : null)
                ->setDuracion($duration !== null && trim($duration) !== '' ? (int)$duration : null);
        }

        return $attributes !== [] ? $attributes : null;
    }
}
