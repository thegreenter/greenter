<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

use DOMDocument;

/**
 * Valor resumen (DigestValue) de la firma del comprobante, el "código hash" de la representación impresa.
 */
final class SignatureDigestReader
{
    private const EXTENSIONS_QUERY = 'ext:UBLExtensions/ext:UBLExtension';
    private const DIGEST_QUERY = 'ext:ExtensionContent/ds:Signature/ds:SignedInfo/ds:Reference/ds:DigestValue';

    private XmlLoader $loader;

    public function __construct(?XmlLoader $loader = null)
    {
        $this->loader = $loader ?? new XmlLoader();
    }

    /**
     * @return string El DigestValue, o cadena vacía si el XML no está firmado
     */
    public function fromDocument(DOMDocument $document): string
    {
        $reader = new XPathReader($document);
        $extensions = $reader->getNodes(self::EXTENSIONS_QUERY);

        // La firma va en la última extensión con firma.
        for ($i = $extensions->length; $i-- > 0;) {
            $digest = $reader->getValue(self::DIGEST_QUERY, $extensions->item($i));
            if ($digest !== null) {
                return $digest;
            }
        }

        return '';
    }

    /**
     * @throws InvalidXmlException
     */
    public function fromString(string $xml): string
    {
        return $this->fromDocument($this->loader->load($xml));
    }

    /**
     * @throws InvalidXmlException
     */
    public function fromFile(string $filename): string
    {
        return $this->fromDocument($this->loader->loadFile($filename));
    }
}
