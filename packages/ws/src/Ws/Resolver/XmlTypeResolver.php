<?php

declare(strict_types=1);

namespace Greenter\Ws\Resolver;

use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Note;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\Voided;
use Greenter\Ws\Reader\XmlDocumentLoader;
use Greenter\Ws\Reader\XmlReaderException;
use Greenter\XmlUtils\DocumentTypeDetector;

/**
 * Clase del modelo que corresponde a un XML.
 */
class XmlTypeResolver implements TypeResolverInterface
{
    /**
     * Tipo de comprobante => clase del modelo.
     */
    private const MODELS = [
        DocumentTypeDetector::FACTURA => Invoice::class,
        DocumentTypeDetector::BOLETA => Invoice::class,
        DocumentTypeDetector::NOTA_CREDITO => Note::class,
        DocumentTypeDetector::NOTA_DEBITO => Note::class,
        DocumentTypeDetector::GUIA_REMISION => Despatch::class,
        DocumentTypeDetector::PERCEPCION => Perception::class,
        DocumentTypeDetector::RETENCION => Retention::class,
        DocumentTypeDetector::RESUMEN_DIARIO => Summary::class,
        DocumentTypeDetector::COMUNICACION_BAJA => Voided::class,
        DocumentTypeDetector::RESUMEN_REVERSION => Reversion::class,
    ];

    private DocumentTypeDetector $detector;

    public function __construct(?DocumentTypeDetector $detector = null)
    {
        $this->detector = $detector ?? new DocumentTypeDetector();
    }

    /**
     * @param \DOMDocument|string $value
     *
     * @return string|null Clase del modelo, cadena vacía si el XML no es un comprobante soportado
     *
     * @throws XmlReaderException Si el contenido no es un XML válido
     */
    public function getType($value): ?string
    {
        $type = $this->detector->detect((new XmlDocumentLoader())->load($value));

        return self::MODELS[$type] ?? '';
    }
}
