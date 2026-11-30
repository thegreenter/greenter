<?php

declare(strict_types=1);

namespace Greenter\Ws\Reader;

use DOMDocument;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;

/**
 * XmlLoader que informa los errores con XmlReaderException (GreenterException).
 *
 * @internal
 */
final class XmlDocumentLoader
{
    /**
     * @param DOMDocument|string|null $value
     *
     * @throws XmlReaderException
     */
    public static function load($value): DOMDocument
    {
        try {
            return XmlLoader::load($value);
        } catch (XmlReaderException $e) {
            throw $e;
        } catch (InvalidXmlException $e) {
            throw new XmlReaderException($e->getMessage(), 0, $e);
        }
    }

    private function __construct()
    {
    }
}
