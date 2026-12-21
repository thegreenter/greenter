<?php

declare(strict_types=1);

namespace Tests\Greenter;

use Greenter\Api;
use Greenter\Ws\Api\ApiFactory;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\Generator\InvoiceFullStore;
use Tests\Fixtures\GeneratorFactory;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Summary\Summary;
use Greenter\Processor\SignedXmlSigner;
use Greenter\Processor\SignerNotConfigurableException;
use Greenter\Processor\XmlSignerInterface;
use Greenter\Services\Api\TokenStoreInterface;
use Greenter\See;
use Greenter\Sunat\GRE\Api\CpeApiInterface;
use Greenter\Sunat\GRE\ApiException;
use Greenter\Sunat\GRE\Model\CpeResponse;
use Greenter\Sunat\GRE\Model\StatusResponse;
use Greenter\Core\Validator\ErrorCodeProviderInterface;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Reader\XmlReaderException;
use Greenter\Ws\Services\SoapClient;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * See y Api como fachadas de DocumentProcessor (sin conexión a SUNAT).
 */
class SeeProcessorTest extends TestCase
{
    public function testSeeLastXml(): void
    {
        $see = $this->createSee($this->createMock(SoapClient::class));

        $this->assertNull($see->getLastXml());
        $xml = $see->getXmlSigned($this->createInvoice());

        $this->assertStringContainsString('<ds:Signature Id="GreenterSign"', (string)$xml);
        $this->assertSame($xml, $see->getLastXml());
    }

    public function testSeeXmlUnsigned(): void
    {
        $signer = $this->createSigner();
        $see = new See($this->createMock(SoapClient::class), $signer);
        $see->setBuilderOptions(['cache' => false]);
        $invoice = $this->createInvoice();

        $xml = $see->getProcessor()->build($invoice);

        $this->assertStringContainsString('<Invoice', $xml);
        $this->assertStringNotContainsString('<ds:Signature', $xml);
        $this->assertSame(
            $see->getXmlSigned($invoice),
            $signer->signXml($xml)
        );
    }

    public function testSeeProcessorIsReused(): void
    {
        $see = new See();
        $processor = $see->getProcessor();

        $this->assertSame($processor, $see->getProcessor());
        $see->setCodeProvider($this->createMock(ErrorCodeProviderInterface::class));
        $this->assertNotSame($processor, $see->getProcessor());
    }

    public function testSeeSendXmlUsesSummaryService(): void
    {
        $response = new stdClass();
        $response->ticket = '1700000000001';
        $client = $this->createMock(SoapClient::class);
        $client->expects($this->once())
            ->method('call')
            ->with('sendSummary', $this->anything())
            ->willReturn($response);

        /** @var SummaryResult $result */
        $result = $this->createSee($client)->sendXml(Summary::class, '20123456789-RC-20261125-1', '<SummaryDocuments/>');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('1700000000001', $result->getTicket());
    }

    public function testSeeSendXmlUnsupportedType(): void
    {
        $this->expectException(DocumentNoSupportException::class);

        (new See())->sendXml(stdClass::class, 'name', '<xml/>');
    }

    /**
     * @dataProvider invalidXmlProvider
     */
    public function testSeeSendXmlFileInvalid(string $xml, string $exception): void
    {
        $this->expectException($exception);

        (new See($this->createMock(SoapClient::class)))->sendXmlFile($xml);
    }

    /**
     * El tipo y el nombre del archivo se obtienen del XML (resumen diario => sendSummary).
     */
    public function testSeeSendXmlFile(): void
    {
        $response = new stdClass();
        $response->ticket = '1700000000002';
        $client = $this->createMock(SoapClient::class);
        $client->expects($this->once())
            ->method('call')
            ->with('sendSummary', $this->callback(function (array $arguments): bool {
                return $arguments['parameters']['fileName'] === '20000000001-RC-20171119-001.zip';
            }))
            ->willReturn($response);

        $xml = file_get_contents(__DIR__.'/../../../ws/tests/Resources/20000000001-RC-20171119-001.xml');

        /** @var SummaryResult $result */
        $result = $this->createSee($client)->sendXmlFile($xml);

        $this->assertTrue($result->isSuccess());
        $this->assertSame('1700000000002', $result->getTicket());
    }

    public function testSeeCredentials(): void
    {
        $client = $this->createMock(SoapClient::class);
        $client->expects($this->exactly(2))
            ->method('setCredentials')
            ->withConsecutive(['20123456789MODDATOS', 'moddatos'], ['20123456789USUARIO', 'clave']);

        $see = $this->createSee($client);
        $see->setCredentials('20123456789MODDATOS', 'moddatos');
        $see->setClaveSOL('20123456789', 'USUARIO', 'clave');
    }

    public function testSeeGetStatus(): void
    {
        $response = new stdClass();
        $response->status = new stdClass();
        $response->status->statusCode = '98';
        $client = $this->createMock(SoapClient::class);
        $client->expects($this->once())
            ->method('call')
            ->with('getStatus', ['parameters' => ['ticket' => '1700000000003']])
            ->willReturn($response);

        $result = $this->createSee($client)->getStatus('1700000000003');

        $this->assertSame('98', $result->getCode());
    }

    public function testSeeGetStatusUsesCodeProvider(): void
    {
        $response = new stdClass();
        $response->status = new stdClass();
        $response->status->statusCode = '0127';
        $client = $this->createMock(SoapClient::class);
        $client->method('call')->willReturn($response);
        $provider = $this->createMock(ErrorCodeProviderInterface::class);
        $provider->expects($this->once())
            ->method('getValue')
            ->with('0127')
            ->willReturn('El ticket no existe');

        $see = $this->createSee($client);
        $see->setCodeProvider($provider);
        $result = $see->getStatus('1700000000004');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('El ticket no existe', $result->getError()->getMessage());
    }

    public function testSeeCustomSigner(): void
    {
        $signer = $this->createMock(XmlSignerInterface::class);
        $signer->expects($this->once())
            ->method('signXml')
            ->with($this->stringContains('<Invoice'))
            ->willReturn('<Invoice>firmado</Invoice>');

        $see = new See($this->createMock(SoapClient::class), $signer);
        $see->setBuilderOptions(['cache' => false]);

        $this->assertSame('<Invoice>firmado</Invoice>', $see->getXmlSigned($this->createInvoice()));
    }

    public function testSeeSetCertificateWithCustomSigner(): void
    {
        $see = new See(null, $this->createMock(XmlSignerInterface::class));

        $this->expectException(SignerNotConfigurableException::class);
        $see->setCertificate('certificado');
    }

    public function testSeeSetCertificate(): void
    {
        $see = new See($this->createMock(SoapClient::class));
        $see->setBuilderOptions(['cache' => false]);
        $see->setCertificate((string)file_get_contents($this->getCertificatePath()));

        $this->assertStringContainsString('<ds:Signature Id="GreenterSign"', (string)$see->getXmlSigned($this->createInvoice()));
    }

    public function invalidXmlProvider(): array
    {
        return [
            'vacío' => ['', XmlReaderException::class],
            'no es XML' => ['texto', XmlReaderException::class],
            'no es comprobante' => ['<Order/>', DocumentNoSupportException::class],
        ];
    }

    public function testApiXmlUnsigned(): void
    {
        $signer = $this->createSigner();
        $api = new Api(null, $this->createMock(ApiFactory::class), $signer);
        /** @var Despatch $despatch */
        $despatch = (new GeneratorFactory())->create(DespatchStore::class)->create();

        $xml = $api->getProcessor()->build($despatch);

        $this->assertStringContainsString('<DespatchAdvice', $xml);
        $this->assertStringNotContainsString('<ds:Signature', $xml);
        $this->assertSame(
            $api->getProcessor()->getXmlSigned($despatch),
            $signer->signXml($xml)
        );
    }

    public function testApiProcessorResetsWithCredentials(): void
    {
        $factory = $this->createMock(ApiFactory::class);
        $factory->expects($this->once())
            ->method('create')
            ->with('client', 'secret', '20123456789USER', 'PASS')
            ->willReturn($this->createCpeApi());

        $api = new Api(null, $factory);
        $processor = $api->getProcessor();
        $this->assertSame($processor, $api->getProcessor());

        $api->setApiCredentials('client', 'secret')->setClaveSOL('20123456789', 'USER', 'PASS');
        $this->assertNotSame($processor, $api->getProcessor());

        /** @var SummaryResult $result */
        $result = $api->sendXml('20123456789-09-T001-1', '<DespatchAdvice/>');
        $this->assertSame('TICKET-1', $result->getTicket());
    }

    public function testApiAuthenticationErrorInResult(): void
    {
        $factory = $this->createMock(ApiFactory::class);
        $factory->method('create')->willThrowException(new ApiException('[401] Unauthorized', 401));
        $api = (new Api(null, $factory))
            ->setApiCredentials('client', 'secret')
            ->setClaveSOL('20123456789', 'USER', 'BAD');

        $result = $api->sendXml('20123456789-09-T001-1', '<DespatchAdvice/>');
        $status = $api->getStatus('TICKET-1');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('0102', $result->getError()->getCode());
        $this->assertSame('0102', $status->getError()->getCode());
    }

    public function testApiGetStatus(): void
    {
        $factory = $this->createMock(ApiFactory::class);
        $factory->method('create')->willReturn($this->createCpeApi());

        $result = (new Api(null, $factory))->getStatus('TICKET-1');

        $this->assertSame('98', $result->getCode());
        $this->assertFalse($result->isSuccess());
    }

    public function testApiSetCertificateWithCustomSigner(): void
    {
        $api = new Api(null, $this->createMock(ApiFactory::class), $this->createMock(XmlSignerInterface::class));

        $this->expectException(SignerNotConfigurableException::class);
        $api->setCertificate('certificado');
    }

    /**
     * El token se busca en el almacén recibido (endpoint local sin servicio: la autenticación falla sin red).
     */
    public function testApiTokenStore(): void
    {
        $store = $this->createMock(TokenStoreInterface::class);
        $store->expects($this->once())
            ->method('get')
            ->with('client')
            ->willReturn(null);
        $store->expects($this->never())->method('set');
        $endpoints = ['auth' => 'http://127.0.0.1:1', 'cpe' => 'http://127.0.0.1:1'];
        $api = (new Api($endpoints, null, null, $store))
            ->setApiCredentials('client', 'secret')
            ->setClaveSOL('20123456789', 'USER', 'PASS');

        $result = $api->getStatus('TICKET-1');

        $this->assertFalse($result->isSuccess());
    }

    private function createCpeApi(): CpeApiInterface
    {
        $cpeApi = $this->createMock(CpeApiInterface::class);
        $cpeApi->method('enviarCpe')->willReturn((new CpeResponse())->setNumTicket('TICKET-1'));
        $cpeApi->method('consultarEnvio')->with('TICKET-1')->willReturn((new StatusResponse())->setCodRespuesta('98'));

        return $cpeApi;
    }

    private function createSee(SoapClient $client): See
    {
        $see = new See($client, $this->createSigner());
        $see->setBuilderOptions(['cache' => false]);

        return $see;
    }

    private function createSigner(): XmlSignerInterface
    {
        return SignedXmlSigner::fromCertificate((string)file_get_contents($this->getCertificatePath()));
    }

    private function getCertificatePath(): string
    {
        return __DIR__.'/../Resources/SFSCert.pem';
    }

    private function createInvoice(): Invoice
    {
        /** @var Invoice $invoice */
        $invoice = (new GeneratorFactory())->create(InvoiceFullStore::class)->create();

        return $invoice;
    }
}
