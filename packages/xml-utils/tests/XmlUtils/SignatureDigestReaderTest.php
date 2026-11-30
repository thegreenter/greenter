<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlUtils;

use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\SignatureDigestReader;
use Greenter\XmlUtils\XmlLoader;
use PHPUnit\Framework\TestCase;

class SignatureDigestReaderTest extends TestCase
{
    private const SIGNED = __DIR__.'/../Resources/signed-invoice.xml';
    private const DIGEST = 'QopX8PilAQ07gETkbx8SN5NFvng=';

    public function testFromFile(): void
    {
        $this->assertSame(self::DIGEST, (new SignatureDigestReader())->fromFile(self::SIGNED));
    }

    public function testFromString(): void
    {
        $this->assertSame(self::DIGEST, (new SignatureDigestReader())->fromString(file_get_contents(self::SIGNED)));
    }

    public function testFromDocument(): void
    {
        $this->assertSame(self::DIGEST, (new SignatureDigestReader())->fromDocument(XmlLoader::loadFile(self::SIGNED)));
    }

    public function testUnsignedReturnsEmpty(): void
    {
        $this->assertSame('', (new SignatureDigestReader())->fromString('<h1>EMPTY</h1>'));
        $this->assertSame('', (new SignatureDigestReader())->fromFile(__DIR__.'/../Resources/empty-sign.xml'));
    }

    public function testInvalidXmlThrows(): void
    {
        $this->expectException(InvalidXmlException::class);

        (new SignatureDigestReader())->fromString('texto');
    }
}
