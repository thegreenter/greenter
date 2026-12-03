<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Resolver;

use DOMDocument;
use Greenter\CpeValidator\Entity\DocumentType;
use Greenter\CpeValidator\Resolver\XmlTypeResolver;
use Greenter\XmlUtils\InvalidXmlException;
use PHPUnit\Framework\TestCase;

class XmlTypeResolverTest extends TestCase
{
    private $xmlTypeResolver;

    protected function setUp(): void
    {
        $this->xmlTypeResolver = new XmlTypeResolver();
    }

    /**
     * @dataProvider getXmlData
     */
    public function testGetType($expectedType, $xml)
    {
        $doc = new DOMDocument();
        $doc->loadXML($xml);

        $type = $this->xmlTypeResolver->getType($doc);

        $this->assertEquals($expectedType, $type);
    }

    public function testGetTypeFromXml()
    {
        $xml = self::ubl('Invoice', '<cbc:ID>F001-1</cbc:ID><cbc:InvoiceTypeCode listID="0101">01</cbc:InvoiceTypeCode>');

        $type = $this->xmlTypeResolver->getTypeFromXml($xml);
        $this->assertEquals(DocumentType::FACTURA, $type);
    }

    public function getXmlData()
    {
        return [
          [DocumentType::FACTURA, self::ubl('Invoice', '<cbc:ID>F001-1</cbc:ID><cbc:InvoiceTypeCode listID="0101">01</cbc:InvoiceTypeCode>')],
          [DocumentType::BOLETA, self::ubl('Invoice', '<cbc:ID>B001-1</cbc:ID><cbc:InvoiceTypeCode listID="0101">03</cbc:InvoiceTypeCode>')],
          [DocumentType::NOTA_CREDITO, self::ubl('CreditNote', '<cbc:ID>FC01-1</cbc:ID>')],
          [DocumentType::NOTA_DEBITO, self::ubl('DebitNote', '<cbc:ID>FD01-1</cbc:ID>')],
          [DocumentType::RESUMEN_DIARIO, self::ubl('SummaryDocuments', '<cbc:ID>RC-20261203-1</cbc:ID>', 'urn:sunat:names:specification:ubl:peru:schema:xsd:SummaryDocuments-1')],
          [DocumentType::COMUNICACION_BAJA, self::ubl('VoidedDocuments', '<cbc:ID>RA-20261203-1</cbc:ID>', 'urn:sunat:names:specification:ubl:peru:schema:xsd:VoidedDocuments-1')],
        ];
    }

    private static function ubl(string $root, string $content, ?string $namespace = null): string
    {
        return '<?xml version="1.0" encoding="utf-8"?>'
            .'<'.$root.' xmlns="'.($namespace ?? 'urn:oasis:names:specification:ubl:schema:xsd:'.$root.'-2').'"'
            .' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            .'<cbc:UBLVersionID>2.1</cbc:UBLVersionID>'.$content.'</'.$root.'>';
    }
    public function testNotFoundType()
    {
        $type = $this->xmlTypeResolver->getTypeFromXml('<ApplicationResponse></ApplicationResponse>');

        $this->assertNull($type);
    }

    public function testInvalidXmlThrows()
    {
        $this->expectException(InvalidXmlException::class);

        $this->xmlTypeResolver->getTypeFromXml('texto');
    }
}
