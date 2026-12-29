<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\DocumentIdentity;
use Greenter\Cpe\DocumentType;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\SoapEndpoints;
use Greenter\Cpe\SoapGateway;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Cpe\SunatCodes;
use Greenter\Cpe\XmlGenerator;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\Voided;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Ws\Services\WsdlProvider;
use Greenter\XMLSecLibs\Sunat\SignedXml;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ConfigurationTest extends TestCase
{
    use CpeTestTrait;

    public function testCertificateSignsXml(): void
    {
        $signed = $this->sunat(fn () => null)->sign($this->document('InvoiceStore'));

        $this->assertSame(DocumentType::Invoice, $signed->type);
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

    public function testRetentionOnlyRequiresItsFields(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('Retention: emisor, serie, correlativo, fechaEmision.');

        (new XmlGenerator())->build(new Retention());
    }

    public function testEveryDocumentTypeHasIdentityFields(): void
    {
        foreach (DocumentType::cases() as $type) {
            $model = $type->model();
            try {
                DocumentIdentity::assertComplete(new $model());
                $this->fail("$model sin datos de identidad");
            } catch (CpeException $e) {
                $this->assertStringContainsString('correlativo', $e->getMessage());
            }
        }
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

        $this->assertEquals(
            new SoapEndpoints(SunatEndpoints::FE_BETA, SunatEndpoints::RETENCION_BETA),
            self::property(SoapGateway::beta($claveSol), 'endpoints')
        );
        $this->assertEquals(
            new SoapEndpoints(
                SunatEndpoints::FE_PRODUCCION,
                SunatEndpoints::RETENCION_PRODUCCION,
                SunatEndpoints::FE_CONSULTA_CDR
            ),
            self::property(SoapGateway::production($claveSol), 'endpoints')
        );
    }

    /**
     * @dataProvider environmentProvider
     */
    public function testEnvironments(string $environment, string $endpoint): void
    {
        $sunat = Sunat::$environment(
            Certificate::fromPem(self::pem()),
            new ClaveSol('20000000001', 'MODDATOS', 'moddatos')
        );

        $gateway = self::property($sunat, 'gateway');
        $client = self::property($gateway, 'createClient')($endpoint, WsdlProvider::getBillPath());

        $this->assertContains($endpoint, get_object_vars(self::property($gateway, 'endpoints')));
        $this->assertInstanceOf(SoapClient::class, $client);
        // __setLocation() devuelve la url anterior.
        $this->assertSame($endpoint, $client->__setLocation('http://127.0.0.1:1/'));
    }

    public function environmentProvider(): array
    {
        return [
            ['beta', SunatEndpoints::FE_BETA],
            ['production', SunatEndpoints::FE_PRODUCCION],
        ];
    }

    /**
     * Cliente SOAP real sin servidor: el error llega en el resultado y conserva el XML.
     */
    public function testRealConnectionError(): void
    {
        $gateway = new SoapGateway(new SoapEndpoints(factura: 'http://127.0.0.1:1/'), static function (string $url) {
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

    public function testDocumentTypeOfModelOrSubclass(): void
    {
        foreach (DocumentType::cases() as $type) {
            $this->assertSame($type, DocumentType::of($type->model()));
        }
        // Reversion extiende Voided: gana el modelo más cercano.
        $this->assertSame(DocumentType::Reversion, DocumentType::of((new class() extends Reversion {})::class));
        $this->assertSame(DocumentType::Voided, DocumentType::of((new class() extends Voided {})::class));

        $this->expectException(DocumentNoSupportException::class);
        DocumentType::of(Company::class);
    }

    public function testErrorWithoutNumericCodeIsService(): void
    {
        $this->assertSame(ErrorType::Service, SunatCodes::typeOf('CDR'));
        $this->assertSame(ErrorType::Service, SunatCodes::typeOf(''));
    }

    public function testExampleCodeOfEachErrorType(): void
    {
        foreach (ErrorType::cases() as $type) {
            $this->assertSame($type, SunatCodes::typeOf(SunatCodes::exampleOf($type)));
        }
    }

    /**
     * @return mixed
     */
    private static function property(object $object, string $name)
    {
        $property = new ReflectionProperty($object, $name);
        $property->setAccessible(true);

        return $property->getValue($object);
    }
}
