<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMDocument;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;
use Greenter\XmlUtils\XPathReader;

trait XmlLoaderTrait
{
    /**
     * @param DOMDocument|string|null $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido
     */
    private function load($value): XPathReader
    {
        return new XPathReader($this->loadDocument($value));
    }

    /**
     * @param DOMDocument|string|null $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido
     */
    private function loadDocument($value): DOMDocument
    {
        try {
            return (new XmlLoader())->load($value);
        } catch (InvalidXmlException $e) {
            throw new XmlParserException($e->getMessage(), 0, $e);
        }
    }
}
