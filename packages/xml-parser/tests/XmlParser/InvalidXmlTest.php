<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use Greenter\Exception\GreenterException;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlParser\Despatch2022Parser;
use Greenter\XmlParser\DespatchParser;
use Greenter\XmlParser\InvoiceParser;
use Greenter\XmlParser\NoteParser;
use Greenter\XmlParser\PerceptionParser;
use Greenter\XmlParser\ReceiptParser;
use Greenter\XmlParser\RetentionParser;
use Greenter\XmlParser\SummaryParser;
use Greenter\XmlParser\VoidedParser;
use Greenter\XmlParser\XmlParserException;
use Greenter\XmlUtils\InvalidXmlException;
use PHPUnit\Framework\TestCase;

/**
 * Los parsers lanzan XmlParserException si el contenido no es un XML válido (antes se ignoraba el error).
 */
class InvalidXmlTest extends TestCase
{
    /**
     * @dataProvider parserProvider
     */
    public function testInvalidXmlThrows(DocumentParserInterface $parser): void
    {
        foreach (['', 'texto', '<Invoice><cbc:ID>'] as $content) {
            try {
                $parser->parse($content);
                $this->fail('Se esperaba XmlParserException para: '.var_export($content, true));
            } catch (XmlParserException $e) {
                $this->assertInstanceOf(InvalidXmlException::class, $e);
                $this->assertInstanceOf(GreenterException::class, $e);
            }
        }
    }

    public function parserProvider(): array
    {
        return [
            'invoice' => [new InvoiceParser()],
            'note' => [new NoteParser()],
            'despatch' => [new DespatchParser()],
            'despatch 2022' => [new Despatch2022Parser()],
            'perception' => [new PerceptionParser()],
            'retention' => [new RetentionParser()],
            'receipt' => [new ReceiptParser()],
            'summary' => [new SummaryParser()],
            'voided' => [new VoidedParser()],
        ];
    }
}
