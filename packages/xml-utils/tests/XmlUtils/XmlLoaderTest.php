<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlUtils;

use DOMDocument;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;
use PHPUnit\Framework\TestCase;

class XmlLoaderTest extends TestCase
{
    public function testLoadString(): void
    {
        $doc = (new XmlLoader())->load('<Invoice xmlns="urn:test"><ID>1</ID></Invoice>');

        $this->assertSame('Invoice', $doc->documentElement->localName);
    }

    public function testLoadDocumentReturnsSameInstance(): void
    {
        $doc = new DOMDocument();
        $doc->loadXML('<Invoice/>');

        $this->assertSame($doc, (new XmlLoader())->load($doc));
    }

    /**
     * @dataProvider invalidProvider
     *
     * @param mixed $value
     */
    public function testLoadInvalidThrows($value, string $message): void
    {
        $this->expectException(InvalidXmlException::class);
        $this->expectExceptionMessage($message);

        (new XmlLoader())->load($value);
    }

    public function invalidProvider(): array
    {
        return [
            'vacío' => ['', 'El contenido XML está vacío.'],
            'espacios' => ["  \n ", 'El contenido XML está vacío.'],
            'null' => [null, 'El contenido XML está vacío.'],
            'texto' => ['texto', 'El contenido no es un XML válido'],
            'mal formado' => ['<Invoice><ID></Invoice>', 'El contenido no es un XML válido'],
            'documento sin raíz' => [new DOMDocument(), 'El documento XML está vacío.'],
        ];
    }

    public function testLoadInvalidDoesNotLeakLibxmlErrors(): void
    {
        $previous = libxml_use_internal_errors(false);
        try {
            (new XmlLoader())->load('<a>');
        } catch (InvalidXmlException $e) {
        } finally {
            $this->assertFalse(libxml_use_internal_errors($previous));
        }

        $this->assertFalse(libxml_get_last_error());
    }

    public function testLoadFile(): void
    {
        $doc = (new XmlLoader())->loadFile(__DIR__.'/../Resources/20505310072-01-F001-00019772.xml');

        $this->assertSame('Invoice', $doc->documentElement->localName);
    }

    public function testLoadFileNotFound(): void
    {
        $this->expectException(InvalidXmlException::class);
        $this->expectExceptionMessage('No se puede leer el archivo XML');

        (new XmlLoader())->loadFile(__DIR__.'/../Resources/no-existe.xml');
    }

    public function testLoadFileInvalid(): void
    {
        $this->expectException(InvalidXmlException::class);

        (new XmlLoader())->loadFile(__FILE__);
    }

    public function testExceptionIsInvalidArgument(): void
    {
        $this->assertInstanceOf(\InvalidArgumentException::class, new InvalidXmlException());
    }
}
