<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\Error;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Service;
use Greenter\Cpe\SoapGateway;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Cpe\XmlGenerator;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Voided\Voided;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\XMLSecLibs\Sunat\SignedXml;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ConfigurationTest extends TestCase
{
    use CpeTestTrait;

    public function testCertificateSignsXml(): void
    {
        $signed = $this->sunat(fn () => null)->sign($this->document('InvoiceStore'));

        $this->assertSame(Invoice::class, $signed->type);
        $this->assertStringContainsString('<ds:DigestValue>'.$signed->hash.'</ds:DigestValue>', $signed->xml);
        $this->assertTrue((new SignedXml())->verifyXml($signed->xml));
    }

    /**
     * @dataProvider invalidPemProvider
     */
    public function testInvalidCertificate(string $pem, string $message): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage($message);

        Certificate::fromPem($pem);
    }

    public function invalidPemProvider(): array
    {
        $a = self::createPem();
        $b = self::createPem();

        return [
            'vacío' => ['', 'clave privada'],
            'sin clave' => [$a['cert'], 'clave privada'],
            'sin certificado' => [$a['key'], 'certificado válido'],
            'clave de otro certificado' => [$a['key'].$b['cert'], 'no corresponde'],
        ];
    }

    public function testClaveSolRequiresRuc(): void
    {
        $this->expectException(CpeException::class);

        new ClaveSol('20000000001MODDATOS', 'MODDATOS', 'moddatos');
    }

    public function testClaveSolRequiresPassword(): void
    {
        $this->expectException(CpeException::class);

        new ClaveSol('20000000001', 'MODDATOS', '');
    }

    public function testMissingIdentityFields(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('Invoice: emisor, tipoDoc, serie, fechaEmision.');

        (new XmlGenerator())->build((new Invoice())->setCorrelativo('1'));
    }

    public function testVoidedOnlyRequiresItsFields(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('Voided: correlativo, fechaEmision.');

        (new XmlGenerator())->build((new Voided())->setEmisor(new Company()));
    }

    public function testInvalidRuc(): void
    {
        $invoice = $this->document('InvoiceStore');
        $invoice->setEmisor((new Company())->setRuc('123'));

        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('RUC');

        $this->sunat(fn () => null)->sign($invoice);
    }

    public function testUnknownDocument(): void
    {
        $this->expectException(DocumentNoSupportException::class);

        (new XmlGenerator())->build(new class implements DocumentInterface {
            public function getName(): string
            {
                return '';
            }
        });
    }

    /**
     * En un proceso aparte: Twig no escribe en caché las plantillas ya cargadas por otros tests.
     *
     * @runInSeparateProcess
     */
    public function testTemplateCache(): void
    {
        $dir = sys_get_temp_dir().'/greenter-cpe-'.bin2hex(random_bytes(6));
        $document = $this->document('InvoiceStore');

        $this->assertSame((new XmlGenerator($dir))->build($document), (new XmlGenerator())->build($document));
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        $this->assertNotEmpty(iterator_to_array($files));
        foreach ($files as $file) {
            $file->isDir() ? rmdir((string)$file) : unlink((string)$file);
        }
        rmdir($dir);
    }

    public function testEndpoints(): void
    {
        $claveSol = new ClaveSol('20000000001', 'MODDATOS', 'moddatos');
        $endpoints = new ReflectionProperty(SoapGateway::class, 'endpoints');
        $endpoints->setAccessible(true);

        $this->assertSame(
            ['fe' => SunatEndpoints::FE_BETA, 'otros' => SunatEndpoints::RETENCION_BETA],
            $endpoints->getValue(SoapGateway::beta($claveSol))
        );
        $this->assertSame(
            ['fe' => SunatEndpoints::FE_PRODUCCION, 'otros' => SunatEndpoints::RETENCION_PRODUCCION],
            $endpoints->getValue(SoapGateway::production($claveSol))
        );
    }

    /**
     * Cliente SOAP real sin servidor: el error llega en el resultado y conserva el XML.
     */
    public function testRealConnectionError(): void
    {
        $gateway = new SoapGateway([Service::Factura->value => 'http://127.0.0.1:1/'], static function (string $url) {
            $client = new SoapClient();
            $client->setService($url);

            return $client;
        });

        $result = (new Sunat(Certificate::fromPem(self::pem()), $gateway))->send($this->document('InvoiceStore'));

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Connection, $result->error->type);
        $this->assertTrue($result->error->retryable);
        $this->assertNotEmpty($result->xml);
    }

    public function testErrorWithoutNumericCodeIsService(): void
    {
        $this->assertSame(ErrorType::Service, (new Error('CDR', ''))->type);
        $this->assertSame(ErrorType::Service, (new Error('', ''))->type);
    }
}
