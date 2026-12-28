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
    public const LIQUIDACION_COMPRA = '04';
    public const NOTA_CREDITO = '07';
    public const NOTA_DEBITO = '08';
    public const GUIA_REMISION = '09';
    public const GUIA_TRANSPORTISTA = '31';
    public const RETENCION = '20';
    public const PERCEPCION = '40';
    public const RESUMEN_DIARIO = 'RC';
    public const COMUNICACION_BAJA = 'RA';
    public const RESUMEN_REVERSION = 'RR';

    /**
     * Elemento raíz => tipo, para los comprobantes que no dependen del contenido.
     */
    private const ROOT_TYPES = [
        'SelfBilledInvoice' => self::LIQUIDACION_COMPRA,
        'CreditNote' => self::NOTA_CREDITO,
        'DebitNote' => self::NOTA_DEBITO,
        'Retention' => self::RETENCION,
        'Perception' => self::PERCEPCION,
        'SummaryDocuments' => self::RESUMEN_DIARIO,
    ];

    /**
     * @return string|null Código del tipo de comprobante, null si el XML no es un comprobante soportado
     */
    public function detect(DOMDocument $document): ?string
    {
        $rootName = (string)$document->documentElement?->localName;

        return match ($rootName) {
            'Invoice' => $this->getInvoiceType($document),
            'VoidedDocuments' => $this->getVoidedType($document),
            'DespatchAdvice' => $this->getDespatchType($document),
            default => self::ROOT_TYPES[$rootName] ?? null,
        };
    }

    private function getInvoiceType(DOMDocument $document): string
    {
        return $this->getValue($document, 'cbc:InvoiceTypeCode') === self::BOLETA ? self::BOLETA : self::FACTURA;
    }

    private function getVoidedType(DOMDocument $document): string
    {
        $id = (string)$this->getValue($document, 'cbc:ID');

        return str_starts_with($id, self::RESUMEN_REVERSION) ? self::RESUMEN_REVERSION : self::COMUNICACION_BAJA;
    }

    private function getDespatchType(DOMDocument $document): string
    {
        return $this->getValue($document, 'cbc:DespatchAdviceTypeCode') === self::GUIA_TRANSPORTISTA
            ? self::GUIA_TRANSPORTISTA
            : self::GUIA_REMISION;
    }

    private function getValue(DOMDocument $document, string $query): ?string
    {
        return (new XPathReader($document))->getValue($query);
    }
}
