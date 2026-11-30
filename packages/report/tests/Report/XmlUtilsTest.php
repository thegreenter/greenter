<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 04/10/2017
 * Time: 04:45 PM.
 */

declare(strict_types=1);

namespace Tests\Greenter\Report;

use DOMDocument;
use Greenter\Report\XmlUtils;
use PHPUnit\Framework\TestCase;

/**
 * XmlUtils (deprecada) delega en Greenter\XmlUtils\SignatureDigestReader.
 */
class XmlUtilsTest extends TestCase
{
    /**
     * @var XmlUtils
     */
    private $utils;

    protected function setUp(): void
    {
        $this->utils = new XmlUtils();
    }

    /**
     * @dataProvider xmlPathProvider
     *
     * @param string $filename
     */
    public function testExtractFromDoc($filename)
    {
        $doc = new DOMDocument();
        @$doc->load($filename);
        $hash = $this->utils->getHashSignFromDoc($doc);

        $this->assertNotEmpty($hash);
    }

    /**
     * @dataProvider xmlPathProvider
     *
     * @param string $filename
     */
    public function testExtractFromFile($filename)
    {
        $hash = $this->utils->getHashSignFromFile($filename);

        $this->assertNotEmpty($hash);
    }

    /**
     * @dataProvider xmlPathProvider
     *
     * @param string $filename
     */
    public function testExtract($filename)
    {
        $xml = file_get_contents($filename);
        $hash = $this->utils->getHashSign($xml);

        $this->assertNotEmpty($hash);
    }

    public function testExtractFromEmptyExt()
    {
        $hash = $this->utils->getHashSign('<h1>EMPTY</h1>');

        $this->assertEmpty($hash);
    }

    public function testExtractFromEmptyDs()
    {
        $hash = $this->utils->getHashSignFromFile(__DIR__.'/../Resources/EmptySign.xml');

        $this->assertEmpty($hash);
    }

    public function testInvalidXmlReturnsEmpty()
    {
        $this->assertSame('', $this->utils->getHashSign('texto'));
        $this->assertSame('', $this->utils->getHashSign(''));
        $this->assertSame('', $this->utils->getHashSignFromFile(__DIR__.'/../Resources/no-existe.xml'));
        $this->assertSame('', $this->utils->getHashSignFromDoc(new DOMDocument()));
    }

    public function testDeprecationNotice()
    {
        $deprecations = [];
        set_error_handler(function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);
        try {
            new XmlUtils();
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $deprecations);
        $this->assertStringContainsString('SignatureDigestReader', $deprecations[0]);
    }

    public function xmlPathProvider()
    {
        $dir = __DIR__.'/../Resources';

        return [
            [$dir.'/20505310072-01-F001-00019772.xml'],
            [$dir.'/20505310072-03-B001-00000088.xml'],
            [$dir.'/dte_1513569521004.xml'],
        ];
    }
}
