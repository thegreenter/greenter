<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlUtils;

use Greenter\XmlUtils\DocumentTypeDetector;
use Greenter\XmlUtils\XmlLoader;
use PHPUnit\Framework\TestCase;

class DocumentTypeDetectorTest extends TestCase
{
    private const CBC = 'xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"';

    /**
     * @dataProvider documentProvider
     */
    public function testDetect(string $xml, ?string $expected): void
    {
        $type = (new DocumentTypeDetector())->detect((new XmlLoader())->load($xml));

        $this->assertSame($expected, $type);
    }

    public function documentProvider(): array
    {
        $ubl = fn (string $root, string $ns, string $content = '') => '<'.$root.' xmlns="urn:oasis:names:specification:ubl:schema:xsd:'.$ns.'" '.self::CBC.'>'.$content.'</'.$root.'>';
        $sunat = fn (string $root, string $ns, string $content = '') => '<'.$root.' xmlns="urn:sunat:names:specification:ubl:peru:schema:xsd:'.$ns.'" '.self::CBC.'>'.$content.'</'.$root.'>';

        return [
            'factura' => [$ubl('Invoice', 'Invoice-2', '<cbc:InvoiceTypeCode>01</cbc:InvoiceTypeCode>'), DocumentTypeDetector::FACTURA],
            'boleta' => [$ubl('Invoice', 'Invoice-2', '<cbc:InvoiceTypeCode>03</cbc:InvoiceTypeCode>'), DocumentTypeDetector::BOLETA],
            'factura sin tipo' => [$ubl('Invoice', 'Invoice-2'), DocumentTypeDetector::FACTURA],
            'liquidación de compra' => [$ubl('SelfBilledInvoice', 'SelfBilledInvoice-2'), DocumentTypeDetector::LIQUIDACION_COMPRA],
            'nota de crédito' => [$ubl('CreditNote', 'CreditNote-2'), DocumentTypeDetector::NOTA_CREDITO],
            'nota de débito' => [$ubl('DebitNote', 'DebitNote-2'), DocumentTypeDetector::NOTA_DEBITO],
            'guía' => [$ubl('DespatchAdvice', 'DespatchAdvice-2'), DocumentTypeDetector::GUIA_REMISION],
            'guía transportista' => [$ubl('DespatchAdvice', 'DespatchAdvice-2', '<cbc:DespatchAdviceTypeCode>31</cbc:DespatchAdviceTypeCode>'), DocumentTypeDetector::GUIA_TRANSPORTISTA],
            'retención' => [$sunat('Retention', 'Retention-1'), DocumentTypeDetector::RETENCION],
            'percepción' => [$sunat('Perception', 'Perception-1'), DocumentTypeDetector::PERCEPCION],
            'resumen' => [$sunat('SummaryDocuments', 'SummaryDocuments-1'), DocumentTypeDetector::RESUMEN_DIARIO],
            'baja' => [$sunat('VoidedDocuments', 'VoidedDocuments-1', '<cbc:ID>RA-20190122-1</cbc:ID>'), DocumentTypeDetector::COMUNICACION_BAJA],
            'reversión' => [$sunat('VoidedDocuments', 'VoidedDocuments-1', '<cbc:ID>RR-20190122-1</cbc:ID>'), DocumentTypeDetector::RESUMEN_REVERSION],
            'no soportado' => ['<Order xmlns="urn:test"/>', null],
            'sin namespace' => ['<Invoice/>', DocumentTypeDetector::FACTURA],
        ];
    }
}
