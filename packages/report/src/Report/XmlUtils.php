<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 04/10/2017
 * Time: 04:41 PM.
 */

namespace Greenter\Report;

use DOMDocument;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\SignatureDigestReader;

/**
 * Valor resumen (DigestValue) de la firma del comprobante.
 *
 * @deprecated desde greenter/report 6.0, se elimina en 7.0: usar Greenter\XmlUtils\SignatureDigestReader
 *             (lanza InvalidXmlException si el XML no es válido, en lugar de devolver una cadena vacía).
 */
final class XmlUtils
{
    private SignatureDigestReader $reader;

    public function __construct()
    {
        @trigger_error(sprintf('"%s" está deprecada desde greenter/report 6.0 y se elimina en 7.0, usar "%s".', self::class, SignatureDigestReader::class), E_USER_DEPRECATED);

        $this->reader = new SignatureDigestReader();
    }

    /**
     * @param string $xml
     *
     * @return string Cadena vacía si el XML no es válido o no está firmado
     */
    public function getHashSign($xml): ?string
    {
        try {
            return $this->reader->fromString((string)$xml);
        } catch (InvalidXmlException $e) {
            return '';
        }
    }

    /**
     * @param string $filename
     *
     * @return string Cadena vacía si el archivo no es un XML válido o no está firmado
     */
    public function getHashSignFromFile($filename): ?string
    {
        try {
            return $this->reader->fromFile((string)$filename);
        } catch (InvalidXmlException $e) {
            return '';
        }
    }

    /**
     * @return string Cadena vacía si el XML no está firmado
     */
    public function getHashSignFromDoc(DOMDocument $document): ?string
    {
        if ($document->documentElement === null) {
            return '';
        }

        return $this->reader->fromDocument($document);
    }
}
