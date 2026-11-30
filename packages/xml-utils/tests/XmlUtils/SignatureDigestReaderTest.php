<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlUtils;

use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\SignatureDigestReader;
use Greenter\XmlUtils\XmlLoader;
use PHPUnit\Framework\TestCase;

class SignatureDigestReaderTest extends TestCase
{
    private const RESOURCES = __DIR__.'/../Resources/';

    /**
     * @dataProvider signedProvider
     */
    public function testFromFile(string $filename, string $digest): void
    {
        $this->assertSame($digest, (new SignatureDigestReader())->fromFile($filename));
    }

    /**
     * @dataProvider signedProvider
     */
    public function testFromString(string $filename, string $digest): void
    {
        $this->assertSame($digest, (new SignatureDigestReader())->fromString(file_get_contents($filename)));
    }

    /**
     * @dataProvider signedProvider
     */
    public function testFromDocument(string $filename, string $digest): void
    {
        $this->assertSame($digest, (new SignatureDigestReader())->fromDocument((new XmlLoader())->loadFile($filename)));
    }

    public function signedProvider(): array
    {
        return [
            'factura' => [self::RESOURCES.'20505310072-01-F001-00019772.xml', 'QopX8PilAQ07gETkbx8SN5NFvng='],
            'boleta' => [self::RESOURCES.'20505310072-03-B001-00000088.xml', 'e8VEaQJV403wQ6SHYaC+F62NO8c='],
            'otro emisor' => [self::RESOURCES.'dte_1513569521004.xml', 'T8CQ0EjaW/LKbvjM38ShzEcWRrg='],
        ];
    }

    public function testUnsignedReturnsEmpty(): void
    {
        $this->assertSame('', (new SignatureDigestReader())->fromString('<h1>EMPTY</h1>'));
        $this->assertSame('', (new SignatureDigestReader())->fromFile(self::RESOURCES.'EmptySign.xml'));
    }

    public function testInvalidXmlThrows(): void
    {
        $this->expectException(InvalidXmlException::class);

        (new SignatureDigestReader())->fromString('texto');
    }
}
