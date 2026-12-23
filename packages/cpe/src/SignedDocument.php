<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Reader\XmlFilenameExtractor;
use Greenter\Ws\Resolver\XmlTypeResolver;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\SignatureDigestReader;
use Greenter\XmlUtils\XmlLoader;

/**
 * Comprobante firmado, listo para guardar y enviar.
 */
final class SignedDocument
{
    /**
     * @param string $type Clase del modelo (ejm: `Invoice::class`)
     * @param string $name Nombre del archivo sin extensión (ejm: `20123456789-01-F001-1`)
     * @param string $hash Valor resumen de la firma (DigestValue), para la representación impresa
     */
    private function __construct(
        public readonly string $type,
        public readonly string $name,
        public readonly string $xml,
        public readonly string $hash
    ) {
    }

    /**
     * @throws CpeException               Si el XML no está firmado o no tiene el RUC del emisor
     * @throws DocumentNoSupportException Si el XML no es un comprobante soportado
     * @throws InvalidXmlException        Si el contenido no es un XML válido, o su versión UBL no está soportada
     */
    public static function fromXml(string $xml): self
    {
        $document = (new XmlLoader())->load($xml);

        $type = (string)(new XmlTypeResolver())->getType($document);
        if ($type === '') {
            throw new DocumentNoSupportException('Comprobante no soportado: '.$document->documentElement?->localName);
        }

        $hash = (new SignatureDigestReader())->fromDocument($document);
        if ($hash === '') {
            throw new CpeException('El XML no está firmado.');
        }

        $name = (string)(new XmlFilenameExtractor())->getFilename($document);
        if (preg_match('/^\d{11}-/', $name) !== 1) {
            throw new CpeException('El RUC del emisor debe tener 11 dígitos.');
        }

        return new self($type, $name, $xml, $hash);
    }
}
