<?php

declare(strict_types=1);

namespace Tests\Greenter\Ws\Reader;

use Greenter\Ws\Reader\CdrZipReader;
use Greenter\Ws\Reader\XmlReaderException;
use Greenter\Ws\Zip\ZipFly;
use PHPUnit\Framework\TestCase;

class CdrZipReaderTest extends TestCase
{
    public function testRead(): void
    {
        $cdr = (new CdrZipReader())->read((string)file_get_contents(__DIR__.'/../../Resources/cdrGRE.zip'));

        $this->assertSame('0', $cdr->getCode());
        $this->assertSame('T001-1', $cdr->getId());
    }

    public function testZipWithoutXml(): void
    {
        $zip = (new ZipFly())->compress('R-20600055519-09-T001-1.txt', 'sin xml');

        $this->expectException(XmlReaderException::class);
        (new CdrZipReader())->read($zip);
    }
}
