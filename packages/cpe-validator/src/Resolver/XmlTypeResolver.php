<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Resolver;

use DOMDocument;
use Greenter\XmlUtils\DocumentTypeDetector;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;

/**
 * Tipo de comprobante (ver DocumentType) según el elemento raíz del XML.
 */
class XmlTypeResolver implements TypeResolverInterface
{
    private DocumentTypeDetector $detector;

    public function __construct(?DocumentTypeDetector $detector = null)
    {
        $this->detector = $detector ?? new DocumentTypeDetector();
    }

    public function getType(DOMDocument $doc): ?string
    {
        return $this->detector->detect($doc);
    }

    /**
     * @throws InvalidXmlException Si el contenido no es un XML válido
     */
    public function getTypeFromXml(?string $xml): ?string
    {
        return $this->getType((new XmlLoader())->load($xml));
    }
}
