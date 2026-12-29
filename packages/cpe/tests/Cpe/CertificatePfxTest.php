<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\CpeException;
use Greenter\XMLSecLibs\Sunat\SignedXml;
use PHPUnit\Framework\TestCase;

class CertificatePfxTest extends TestCase
{
    use CpeTestTrait;

    public function testSignsLikePem(): void
    {
        ['key' => $key, 'cert' => $cert, 'pem' => $pem] = self::createPem();
        // Un PFX suele incluir también los certificados de la entidad emisora.
        openssl_pkcs12_export($cert, $pfx, $key, 'clave', ['extracerts' => [self::createPem()['cert']]]);
        $xml = '<Invoice><ExtensionContent/></Invoice>';

        $signed = Certificate::fromPfx($pfx, 'clave')->sign($xml);

        $this->assertSame(Certificate::fromPem($pem)->sign($xml), $signed);
        $this->assertTrue((new SignedXml())->verifyXml($signed));
    }

    public function testWrongPassword(): void
    {
        ['key' => $key, 'cert' => $cert] = self::createPem();
        openssl_pkcs12_export($cert, $pfx, $key, 'clave');

        $this->assertPfxError('contraseña', $pfx, 'otra');
    }

    public function testNotPfx(): void
    {
        $this->assertPfxError('no es un archivo PFX', self::pem(), 'clave');
        $this->assertPfxError('no es un archivo PFX', '', 'clave');
    }

    /**
     * Cifrado RC2, contraseña correcta.
     */
    public function testLegacyEncryption(): void
    {
        if (OPENSSL_VERSION_NUMBER < 0x30000000) {
            $this->markTestSkipped('OpenSSL 1.1 admite el cifrado antiguo.');
        }

        $pfx = (string)file_get_contents(__DIR__.'/../Resources/legacy.pfx');

        $this->assertPfxError('-legacy', $pfx, 'abc');
        $this->assertPfxError('contraseña', $pfx, 'otra');
    }

    public function testWithoutPrivateKey(): void
    {
        $this->assertPfxError('clave privada', (string)file_get_contents(__DIR__.'/../Resources/no-key.pfx'), 'abc');
    }

    private function assertPfxError(string $expected, string $pfx, string $password): void
    {
        try {
            Certificate::fromPfx($pfx, $password);
            $this->fail('Debe lanzar una excepción');
        } catch (CpeException $e) {
            $this->assertStringContainsString($expected, $e->getMessage());
        }
    }

    public function testInvalidCertificateLeavesNoOpensslErrors(): void
    {
        foreach ([fn () => Certificate::fromPem('no es pem'), fn () => Certificate::fromPfx('no es pfx', '')] as $load) {
            try {
                $load();
                $this->fail('Debe lanzar una excepción');
            } catch (CpeException) {
                $this->assertFalse(openssl_error_string());
            }
        }
    }
}
