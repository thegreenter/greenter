<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Entity;

use Greenter\XmlUtils\DocumentTypeDetector;

/**
 * Document Type (Cat. 01)
 *
 * Class DocumentType
 */
class DocumentType
{
    public const FACTURA = DocumentTypeDetector::FACTURA;
    public const BOLETA = DocumentTypeDetector::BOLETA;
    public const LIQUIDACION_COMPRA = DocumentTypeDetector::LIQUIDACION_COMPRA;
    public const NOTA_CREDITO = DocumentTypeDetector::NOTA_CREDITO;
    public const NOTA_DEBITO = DocumentTypeDetector::NOTA_DEBITO;
    public const RESUMEN_DIARIO = DocumentTypeDetector::RESUMEN_DIARIO;
    public const COMUNICACION_BAJA = DocumentTypeDetector::COMUNICACION_BAJA;
    public const GUIA_REMISION = DocumentTypeDetector::GUIA_REMISION;
    public const RETENCION = DocumentTypeDetector::RETENCION;
    public const PERCEPCION = DocumentTypeDetector::PERCEPCION;
    public const RESUMEN_REVERSION = DocumentTypeDetector::RESUMEN_REVERSION;
}
