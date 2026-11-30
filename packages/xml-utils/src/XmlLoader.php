<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

use DOMDocument;

/**
 * Carga XML sin acceso a red (LIBXML_NONET) y sin silenciar errores: lanza InvalidXmlException.
 */
final class XmlLoader
{
    /**
     * @param string|DOMDocument|null $xml Contenido XML o documento ya cargado (se devuelve tal cual)
     *
     * @throws InvalidXmlException Si el contenido está vacío o no es un XML válido
     */
    public static function load($xml): DOMDocument
    {
        if ($xml instanceof DOMDocument) {
            if ($xml->documentElement === null) {
                throw new InvalidXmlException('El documento XML está vacío.');
            }

            return $xml;
        }

        if (!is_string($xml) || trim($xml) === '') {
            throw new InvalidXmlException('El contenido XML está vacío.');
        }

        $doc = new DOMDocument();

        return self::parse(static fn (): bool => $doc->loadXML($xml, LIBXML_NONET), $doc, 'El contenido no es un XML válido');
    }

    /**
     * @throws InvalidXmlException Si el archivo no se puede leer o no es un XML válido
     */
    public static function loadFile(string $filename): DOMDocument
    {
        if (!is_file($filename) || !is_readable($filename)) {
            throw new InvalidXmlException("No se puede leer el archivo XML: $filename.");
        }

        $doc = new DOMDocument();

        return self::parse(static fn (): bool => $doc->load($filename, LIBXML_NONET), $doc, "El archivo $filename no es un XML válido");
    }

    /**
     * @param callable(): bool $loader
     */
    private static function parse(callable $loader, DOMDocument $doc, string $message): DOMDocument
    {
        $useErrors = libxml_use_internal_errors(true);
        try {
            $loaded = $loader();
            $error = libxml_get_last_error();
            libxml_clear_errors();
        } finally {
            libxml_use_internal_errors($useErrors);
        }

        if (!$loaded || $doc->documentElement === null) {
            $detail = $error ? ': '.trim($error->message) : '';

            throw new InvalidXmlException($message.$detail.'.');
        }

        return $doc;
    }

    private function __construct()
    {
    }
}
