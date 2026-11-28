<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Xml;

use DOMDocument;
use Greenter\CpeValidator\Parser\ResultParserInterface;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Xml\XslValidator;
use Greenter\CpeValidator\Xml\XsltFunctions;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class XslValidatorTest extends TestCase
{
    public function testNotSetXsl()
    {
        $this->expectException(InvalidArgumentException::class);
        $validator = new XslValidator($this->createResultParserMock());
        $docEmpty = new DOMDocument();
        $validator->validate('a.xml', $docEmpty);
    }

    /**
     * @dataProvider functionsClassProvider
     */
    public function testXsltFunctions(string $functionsClass): void
    {
        $xsl = new DOMDocument();
        $xsl->loadXML(<<<XSL
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:php="http://php.net/xsl">
    <xsl:template match="/">
        <xsl:if test="php:function('{$functionsClass}::matches', '^(2.1)$', string(/doc/@ubl)) = 1">
            <xsl:message terminate="no">MATCH</xsl:message>
        </xsl:if>
    </xsl:template>
</xsl:stylesheet>
XSL);
        $doc = new DOMDocument();
        $doc->loadXML('<doc ubl="2.1"/>');

        $parser = $this->createMock(ResultParserInterface::class);
        $parser->method('parse')->willReturnCallback(
            static fn (string $message) => str_contains($message, 'MATCH') ? new CpeError() : null
        );
        $validator = new XslValidator($parser);
        $validator->setXsl($xsl);

        $this->assertCount(1, $validator->validate('a.xml', $doc));
        $this->assertStringContainsString($functionsClass, (string)$xsl->saveXML(), 'No modifica el XSL recibido');
    }

    public function functionsClassProvider(): array
    {
        return [
            'actual' => [XsltFunctions::class],
            'anterior a v6' => ['Greenter\\Validator\\Xml\\XsltFunctions'],
        ];
    }

    private function createResultParserMock(): ResultParserInterface
    {
        $stub = $this
            ->getMockBuilder(ResultParserInterface::class)
            ->getMock();

        $stub->method('parse')
            ->willReturn(null);

        /**@var ResultParserInterface $stub */
        return $stub;
    }
}