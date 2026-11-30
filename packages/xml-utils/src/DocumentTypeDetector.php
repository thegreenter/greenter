<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

use DOMDocument;

/**
 * Tipo de comprobante SUNAT de un XML, según su elemento raíz.
 */
final class DocumentTypeDetector
{
    public const FACTURA = '01';
    public const BOLETA = '03';
    public const NOTA_CREDITO = '07';
    public const NOTA_DEBITO = '08';
    public const GUIA_REMISION = '09';
    public const RETENCION = '20';
    public const PERCEPCION = '40';
    public const RESUMEN_DIARIO = 'RC';
    public const COMUNICACION_BAJA = 'RA';
    public const RESUMEN_REVERSION = 'RR';

    /**
     * @return string|null Código del tipo de comprobante, null si el XML no es un comprobante soportado
     */
    public function detect(DOMDocument $document): ?string
    {
        $root = $document->documentElement;
        if ($root === null) {
            return null;
        }

        switch ($root->localName) {
            case 'Invoice':
                return $this->getValue($document, 'cbc:InvoiceTypeCode') === self::BOLETA ? self::BOLETA : self::FACTURA;
            case 'CreditNote':
                return self::NOTA_CREDITO;
            case 'DebitNote':
                return self::NOTA_DEBITO;
            case 'DespatchAdvice':
                return self::GUIA_REMISION;
            case 'Retention':
                return self::RETENCION;
            case 'Perception':
                return self::PERCEPCION;
            case 'SummaryDocuments':
                return self::RESUMEN_DIARIO;
            case 'VoidedDocuments':
                return str_starts_with((string)$this->getValue($document, 'cbc:ID'), self::RESUMEN_REVERSION)
                    ? self::RESUMEN_REVERSION
                    : self::COMUNICACION_BAJA;
            default:
                return null;
        }
    }

    private function getValue(DOMDocument $document, string $query): ?string
    {
        return (new XPathReader($document))->getValue($query);
    }
}
