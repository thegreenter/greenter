<?php

declare(strict_types=1);

namespace Greenter\Ws\Reader;

use Greenter\Model\Response\CdrResponse;
use Greenter\Ws\Zip\DecompressInterface;
use Greenter\Ws\Zip\ZipDecompressDecorator;
use Greenter\Ws\Zip\ZipFly;

/**
 * Lee el CDR (constancia de recepción) desde el zip que devuelve SUNAT.
 */
final class CdrZipReader
{
    private DecompressInterface $decompressor;
    private CdrReaderInterface $reader;

    public function __construct(?DecompressInterface $decompressor = null, ?CdrReaderInterface $reader = null)
    {
        $this->decompressor = $decompressor ?? new ZipDecompressDecorator(new ZipFly());
        $this->reader = $reader ?? new DomCdrReader(new XmlReader());
    }

    /**
     * @param string|null $zipContent Zip del CDR
     *
     * @throws XmlReaderException Si el zip no contiene el XML del CDR
     */
    public function read(?string $zipContent): ?CdrResponse
    {
        return $this->reader->getCdrResponse($this->getXml($zipContent));
    }

    private function getXml(?string $zipContent): string
    {
        $filter = static fn (?string $filename): bool => 'xml' === strtolower(pathinfo((string)$filename, PATHINFO_EXTENSION));
        $files = $this->decompressor->decompress($zipContent, $filter);

        return empty($files) ? '' : (string)$files[0]['content'];
    }
}
