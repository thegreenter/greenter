<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Xml;

use DOMDocument;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Parser\ErrorResultParser;
use Greenter\CpeValidator\Xml\XslException;
use Greenter\CpeValidator\Xml\XslValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class XslValidatorTest extends TestCase
{
    public function testNotSetXsl()
    {
        $this->expectException(InvalidArgumentException::class);
        $validator = new XslValidator(new ErrorResultParser());
        $validator->validate('a.xml', new DOMDocument());
    }

    public function testStopOnFirstError(): void
    {
        $this->assertSame(['2074'], $this->validateFixture(new XslValidator(new ErrorResultParser())));
    }

    public function testAllErrors(): void
    {
        $validator = new XslValidator(new ErrorResultParser(), false);

        $this->assertSame(['2074', '2072'], $this->validateFixture($validator));
    }

    public function testIgnoreOtherMessages(): void
    {
        $errors = $this->validateBody('<xsl:message>INFO</xsl:message><xsl:message>2|4000|OBS</xsl:message>');

        $this->assertCount(1, $errors);
        $this->assertSame('4000', $errors[0]->getCode());
    }

    /**
     * @dataProvider invalidXslProvider
     */
    public function testInvalidXsl(string $body, string $message): void
    {
        $this->expectException(XslException::class);
        $this->expectExceptionMessage($message);

        $this->validateBody($body);
    }

    public function invalidXslProvider(): array
    {
        return [
            'no compila' => ['<xsl:value-of select="a["/>', 'No se puede compilar el XSL'],
            'template inexistente' => ['<xsl:call-template name="no"/>', "The called template 'no' was not found"],
            'función no registrada' => ['<xsl:value-of select="php:function(\'strlen\', \'a\')"/>', 'strlen'],
            'argumentos faltantes' => ['<xsl:value-of select="php:function(\'preg_match\')"/>', 'Error al ejecutar el XSL: preg_match() expects at least 2 arguments'],
            'regex inválida' => ['<xsl:value-of select="php:function(\'preg_match\', \'~(~\', \'a\')"/>', 'preg_match'],
            'catálogo inexistente' => ['<xsl:value-of select="document(\'/no-existe.xml\')"/>', 'no-existe.xml'],
        ];
    }

    public function testRestoreHandlers(): void
    {
        $state = libxml_use_internal_errors(false);
        try {
            $this->validateBody('<xsl:call-template name="no"/>');
            $this->fail('Se esperaba XslException');
        } catch (XslException $e) {
            $this->assertFalse(libxml_use_internal_errors($state));
            $this->assertSame([], libxml_get_errors());
        }
    }

    /**
     * @return string[]
     */
    private function validateFixture(XslValidator $validator): array
    {
        $xsl = new DOMDocument();
        $xsl->load(__DIR__.'/../../Resources/2.X/ValidaExprRegFactura-2.0.1.xsl');
        $validator->setXsl($xsl);

        $doc = new DOMDocument();
        $doc->loadXML(<<<XML
<Invoice xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
<cbc:UBLVersionID>2.0</cbc:UBLVersionID>
<cbc:CustomizationID>1.0</cbc:CustomizationID>
</Invoice>
XML);

        return array_map(static fn (CpeError $error) => (string)$error->getCode(), $validator->validate('a.xml', $doc));
    }

    /**
     * @return CpeError[]
     */
    private function validateBody(string $body): array
    {
        $xsl = new DOMDocument();
        $xsl->loadXML(<<<XSL
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:php="http://php.net/xsl">
    <xsl:template match="/">{$body}</xsl:template>
</xsl:stylesheet>
XSL);
        $doc = new DOMDocument();
        $doc->loadXML('<doc/>');

        $validator = new XslValidator(new ErrorResultParser());
        $validator->setXsl($xsl);

        return $validator->validate('a.xml', $doc);
    }
}
