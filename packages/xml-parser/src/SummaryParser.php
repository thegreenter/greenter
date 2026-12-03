<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Document;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryGratuitas;
use Greenter\Model\Summary\SummaryPerception;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Resumen diario de boletas y notas (UBL 2.0, cbc:CustomizationID 1.1).
 *
 * Lee los campos que genera la plantilla summary de greenter/xml: el XML generado desde el resultado es igual al
 * original. Las fechas se interpretan en la hora de Perú (America/Lima).
 */
class SummaryParser implements DocumentParserInterface
{
    use XmlLoaderTrait;
    use ValueConverterTrait;

    private const DETAIL = 'detail';
    private const GRATUITAS = 'gratuitas';

    /**
     * Totales por tipo de operación (catálogo 11): modelo y setter.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const TOTALS = [
        '01' => [self::DETAIL, 'setMtoOperGravadas'],
        '02' => [self::DETAIL, 'setMtoOperExoneradas'],
        '03' => [self::DETAIL, 'setMtoOperInafectas'],
        '04' => [self::DETAIL, 'setMtoOperExportacion'],
        '05' => [self::DETAIL, 'setMtoOperGratuitas'],
        '06' => [self::GRATUITAS, 'setMtoGravadas'],
        '07' => [self::GRATUITAS, 'setMtoExoneradas'],
        '08' => [self::GRATUITAS, 'setMtoInafectas'],
        '09' => [self::GRATUITAS, 'setMtoExportacion'],
    ];

    /**
     * Tributos por código (catálogo 05): modelo y setter del monto.
     * PHP guarda las claves numéricas como int; la búsqueda con el código leído del XML (string) las encuentra igual.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const TAXES = [
        '1000' => [self::DETAIL, 'setMtoIGV'],
        '1016' => [self::DETAIL, 'setMtoIvap'],
        '2000' => [self::DETAIL, 'setMtoISC'],
        '7152' => [self::DETAIL, 'setMtoIcbper'],
        '9996' => [self::GRATUITAS, 'setMtoIgv'],
        '9999' => [self::DETAIL, 'setMtoOtrosTributos'],
    ];

    /**
     * Tributos con el porcentaje de IGV (cbc:Percent): IGV e IGV de operaciones gratuitas.
     */
    private const IGV_CODES = ['1000', '9996'];

    private XPathReader $reader;

    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es un resumen diario
     */
    public function parse($value): ?DocumentInterface
    {
        $this->reader = $xml = $this->load($value);
        $root = $xml->getRoot();
        if ($root === null || $root->localName !== 'SummaryDocuments') {
            throw new XmlParserException('Se esperaba un resumen diario SummaryDocuments.');
        }

        [, , $correlativo] = $this->splitId($xml->getValue('cbc:ID'), 3);
        $details = [];
        foreach ($xml->getNodes('sac:SummaryDocumentsLine') as $node) {
            /** @var DOMElement $node */
            $details[] = $this->getDetail($node);
        }

        $summary = (new Summary())
            ->setCorrelativo($correlativo)
            ->setFecGeneracion($this->toDate($xml->getValue('cbc:ReferenceDate')))
            ->setFecResumen($this->toDate($xml->getValue('cbc:IssueDate')))
            ->setCompany($this->getCompany())
            ->setDetails($details);

        $currency = $xml->getValue('sac:SummaryDocumentsLine/sac:TotalAmount/@currencyID');
        if ($currency !== null && trim($currency) !== '') {
            $summary->setMoneda(trim($currency));
        }

        return $summary;
    }

    private function getCompany(): Company
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:AccountingSupplierParty');

        return (new Company())
            ->setRuc($xml->getValue('cbc:CustomerAssignedAccountID', $node))
            ->setNombreComercial($xml->getValue('cac:Party/cac:PartyName/cbc:Name', $node))
            ->setRazonSocial($xml->getValue('cac:Party/cac:PartyLegalEntity/cbc:RegistrationName', $node));
    }

    private function getDetail(DOMElement $node): SummaryDetail
    {
        $xml = $this->reader;
        $detail = (new SummaryDetail())
            ->setTipoDoc($xml->getValue('cbc:DocumentTypeCode', $node))
            ->setSerieNro($xml->getValue('cbc:ID', $node))
            ->setEstado($this->trimmed($xml->getValue('cac:Status/cbc:ConditionCode', $node)))
            ->setTotal($this->toFloat($xml->getValue('sac:TotalAmount', $node)))
            ->setMtoOtrosCargos($this->toFloat($xml->getValue('cac:AllowanceCharge[normalize-space(cbc:ChargeIndicator)="true"]/cbc:Amount', $node)))
            ->setPercepcion($this->getPerception($node));

        $customer = $xml->getNode('cac:AccountingCustomerParty', $node);
        if ($customer !== null) {
            $detail->setClienteNro($this->trimmed($xml->getValue('cbc:CustomerAssignedAccountID', $customer)))
                ->setClienteTipo($this->trimmed($xml->getValue('cbc:AdditionalAccountID', $customer)))
                ->setClienteNombre($xml->getValue('cac:Party/cac:PartyLegalEntity/cbc:RegistrationName', $customer));
        }

        $ref = $xml->getNode('cac:BillingReference/cac:InvoiceDocumentReference', $node);
        if ($ref !== null) {
            $detail->setDocReferencia((new Document())
                ->setTipoDoc($this->trimmed($xml->getValue('cbc:DocumentTypeCode', $ref)))
                ->setNroDoc($this->trimmed($xml->getValue('cbc:ID', $ref))));
        }

        $gratuitas = new SummaryGratuitas();
        $hasGratuitas = $this->loadTotals($detail, $gratuitas, $node);
        $hasGratuitas = $this->loadTaxes($detail, $gratuitas, $node) || $hasGratuitas;
        if ($hasGratuitas) {
            $detail->setGratuitas($gratuitas);
        }

        return $detail;
    }

    private function getPerception(DOMElement $node): ?SummaryPerception
    {
        $xml = $this->reader;
        $ref = $xml->getNode('sac:SUNATPerceptionSummaryDocumentReference', $node);
        if ($ref === null) {
            return null;
        }

        return (new SummaryPerception())
            ->setCodReg($this->trimmed($xml->getValue('sac:SUNATPerceptionSystemCode', $ref)))
            ->setTasa($this->toFloat($xml->getValue('sac:SUNATPerceptionPercent', $ref)))
            ->setMto($this->toFloat($xml->getValue('cbc:TotalInvoiceAmount', $ref)))
            ->setMtoTotal($this->toFloat($xml->getValue('sac:SUNATTotalCashed', $ref)))
            ->setMtoBase($this->toFloat($xml->getValue('cbc:TaxableAmount', $ref)));
    }

    /**
     * Totales por tipo de operación (sac:BillingPayment, catálogo 11).
     *
     * @return bool Si hay operaciones gratuitas por tipo (06 a 09)
     */
    private function loadTotals(SummaryDetail $detail, SummaryGratuitas $gratuitas, DOMElement $node): bool
    {
        $xml = $this->reader;
        $hasGratuitas = false;
        foreach ($xml->getNodes('sac:BillingPayment', $node) as $payment) {
            $code = $this->trimmed($xml->getValue('cbc:InstructionID', $payment));
            [$target, $setter] = self::TOTALS[$code] ?? [null, null];
            if ($setter === null) {
                continue;
            }

            $value = $this->toFloat($xml->getValue('cbc:PaidAmount', $payment));
            if ($target === self::GRATUITAS) {
                $gratuitas->$setter($value);
                $hasGratuitas = true;
            } else {
                $detail->$setter($value);
            }
        }

        return $hasGratuitas;
    }

    /**
     * Tributos (cac:TaxTotal) por código del catálogo 05.
     *
     * @return bool Si hay IGV de operaciones gratuitas (9996)
     */
    private function loadTaxes(SummaryDetail $detail, SummaryGratuitas $gratuitas, DOMElement $node): bool
    {
        $xml = $this->reader;
        $hasGratuitas = false;
        foreach ($xml->getNodes('cac:TaxTotal', $node) as $tax) {
            $code = $this->trimmed($xml->getValue('cac:TaxSubtotal/cac:TaxCategory/cac:TaxScheme/cbc:ID', $tax));
            [$target, $setter] = self::TAXES[$code] ?? [null, null];
            if ($setter === null) {
                continue;
            }

            $value = $this->toFloat($xml->getValue('cbc:TaxAmount', $tax));
            if ($target === self::GRATUITAS) {
                $gratuitas->$setter($value);
                $hasGratuitas = true;
            } else {
                $detail->$setter($value);
            }

            $percent = in_array($code, self::IGV_CODES, true)
                ? $this->toFloat($xml->getValue('cac:TaxSubtotal/cac:TaxCategory/cbc:Percent', $tax))
                : null;
            if ($percent !== null) {
                $detail->setPorcentajeIgv($percent);
            }
        }

        return $hasGratuitas;
    }

    private function trimmed(?string $value): ?string
    {
        return $value !== null ? trim($value) : null;
    }
}
