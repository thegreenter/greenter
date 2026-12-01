<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlUtils;

use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;
use Greenter\XmlUtils\XPathReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class XPathReaderTest extends TestCase
{
    private const XML = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
    <cbc:UBLVersionID>2.1</cbc:UBLVersionID>
    <cbc:ID>F001-1</cbc:ID>
    <cac:InvoiceLine><cbc:ID>1</cbc:ID></cac:InvoiceLine>
    <cac:InvoiceLine><cbc:ID>2</cbc:ID></cac:InvoiceLine>
</Invoice>
XML;

    public function testRelativeQueryFromRoot(): void
    {
        $reader = $this->read(self::XML);

        $this->assertSame('F001-1', $reader->getValue('cbc:ID'));
        $this->assertSame('2.1', $reader->getValue('cbc:UBLVersionID'));
    }

    public function testAbsoluteQueryWithRootPrefix(): void
    {
        $reader = $this->read(self::XML);

        $this->assertSame('F001-1', $reader->getValue('/x:Invoice/cbc:ID'));
    }

    public function testContextNode(): void
    {
        $reader = $this->read(self::XML);
        $lines = $reader->getNodes('cac:InvoiceLine');

        $this->assertSame(2, $lines->length);
        $this->assertSame('2', $reader->getValue('cbc:ID', $lines->item(1)));
        $this->assertSame('cac:InvoiceLine', $reader->getNode('cac:InvoiceLine')->nodeName);
    }

    public function testDefaultValue(): void
    {
        $reader = $this->read(self::XML);

        $this->assertNull($reader->getValue('cbc:Note'));
        $this->assertSame('', $reader->getValue('cbc:Note', null, ''));
        $this->assertNull($reader->getNode('cbc:Note'));
    }

    /**
     * Los prefijos UBL funcionan aunque el documento use otros prefijos para los mismos namespaces.
     */
    public function testUblPrefixesAreRegistered(): void
    {
        $xml = '<ar:ApplicationResponse xmlns:ar="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            .' xmlns:b="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"><b:ID>123</b:ID></ar:ApplicationResponse>';
        $reader = $this->read($xml);

        $this->assertSame('123', $reader->getValue('cbc:ID'));
        $this->assertSame('ApplicationResponse', $reader->getRoot()->localName);
        $this->assertSame($reader->getRoot(), $reader->getDocument()->documentElement);
        $this->assertSame($reader->getDocument(), $reader->getXpath()->document);
    }

    public function testInvalidQueryThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->read(self::XML)->getValue('cbc:ID[');
    }

    public function testLoadInvalidXmlThrows(): void
    {
        $this->expectException(InvalidXmlException::class);

        $this->read('texto');
    }

    private function read(string $xml): XPathReader
    {
        return new XPathReader((new XmlLoader())->load($xml));
    }
}
