<?php

declare(strict_types=1);

namespace Tests\Greenter\Ws\Api;

use Greenter\Ws\Api\GreSender;
use Greenter\Model\Response\SummaryResult;
use Greenter\Sunat\GRE\Api\CpeApiInterface;
use Greenter\Sunat\GRE\ApiException;
use Greenter\Sunat\GRE\Model\CpeError;
use Greenter\Sunat\GRE\Model\CpeErrorValidation;
use Greenter\Sunat\GRE\Model\CpeResponse;
use Greenter\Sunat\GRE\Model\ModelInterface;
use Greenter\Sunat\GRE\Model\StatusResponse;
use Greenter\Services\StatusServiceInterface;
use Greenter\Ws\Services\CustomErrorCodes;
use Greenter\Ws\Services\ExtService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Mockery;
use PHPUnit\Framework\TestCase;

class GreSenderTest extends TestCase
{
    public function testSendValid(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('enviarCpe')
            ->andReturn(CpeResponse::fromArray(['numTicket' => 'a.b.c', 'fecRecepcion' => '2023-01-10T20:10:50']));
        $sender = new GreSender($api);

        $nameXml = '20600055519-01-F001-00000001';
        $xml = file_get_contents(__DIR__."/../../Resources/$nameXml.xml");
        /**@var $result SummaryResult */
        $result = $sender->send($nameXml, $xml);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('a.b.c', $result->getTicket());
    }

    public function testSendInValid(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('enviarCpe')
            ->andThrowExceptions([
               $this->createException(422, CpeErrorValidation::fromArray([
                   'cod' => '422',
                   'msg' => 'Unprocessable Entity',
                   'errors' => [['cod' => '501', 'msg' => 'El valor de codCpe no permitido o no valido']]
               ])),
                $this->createException(500, CpeError::fromArray(['cod' => '500', 'msg' => 'Internal Server Error'])),
                $this->createException(400, new CpeError())
            ]);
        $sender = new GreSender($api);

        $nameXml = '20600055519-01-F001-00000001';
        $xml = file_get_contents(__DIR__."/../../Resources/$nameXml.xml");
        /**@var $result SummaryResult */
        $result = $sender->send($nameXml, $xml);

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('501', $result->getError()->getCode());

        /**@var $result SummaryResult */
        $result = $sender->send($nameXml, $xml);

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('500', $result->getError()->getCode());

        /**@var $result SummaryResult */
        $result = $sender->send($nameXml, $xml);

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('API', $result->getError()->getCode());
    }

    public function testStatusCompleted(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('consultarEnvio')
            ->andReturn(
                StatusResponse::fromArray([
                    'codRespuesta' => '0',
                    'arcCdr' => base64_encode(file_get_contents(__DIR__."/../../Resources/cdrGRE.zip")),
                    'indCdrGenerado' => '1',
                ])
            );
        $sender = new GreSender($api);
        $result = $sender->getStatus('a.b.c');
        $cdr = $result->getCdrResponse();
        $this->assertTrue($result->isSuccess());
        $this->assertNotEmpty($result->getCdrZip());
        $this->assertStringStartsWith('https://e-factura.sunat.gob.pe/', $cdr->getReference());
        $this->assertEquals(1, count($cdr->getNotes()));
        $this->assertEquals('T001-1', $cdr->getId());
        $this->assertEquals('0', $cdr->getCode());
    }

    public function testStatusPending(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('consultarEnvio')
            ->andThrowExceptions([
                $this->createException(500, CpeError::fromArray(['cod' => '500', 'msg' => 'Internal Server Error'])),
            ]);
        $sender = new GreSender($api);
        $result = $sender->getStatus('a.b.c');

        $this->assertFalse($result->isSuccess());
        $this->assertEmpty($result->getCode());
        $this->assertNotNull($result->getError());
    }

    public function testStatusError(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('consultarEnvio')
            ->andReturn(
                StatusResponse::fromArray([
                    'codRespuesta' => '98',
                    'indCdrGenerado' => '0',
                ]),
                StatusResponse::fromArray([
                    'codRespuesta' => '99',
                    'error' => [
                        'numError' => '1345',
                        'desError' => 'El RUC no valido'
                    ],
                    'indCdrGenerado' => '0',
                ])
            );
        $sender = new GreSender($api);
        $result = $sender->getStatus('a.b.c');

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('98', $result->getCode());

        $result = $sender->getStatus('a.b.c');

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('99', $result->getCode());
        $this->assertEquals('1345', $result->getError()->getCode());
    }

    public function testLazyApiIsCreatedOnce(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('enviarCpe')->andReturn(CpeResponse::fromArray(['numTicket' => 'a.b.c']));
        $api->shouldReceive('consultarEnvio')->andReturn(StatusResponse::fromArray(['codRespuesta' => '98']));
        $calls = 0;
        $sender = new GreSender(function () use ($api, &$calls) {
            $calls++;

            return $api;
        });

        $this->assertSame(0, $calls);
        $this->assertTrue($sender->send('20600055519-09-T001-1', '<DespatchAdvice/>')->isSuccess());
        $this->assertSame('98', $sender->getStatus('a.b.c')->getCode());
        $this->assertSame(1, $calls);
    }

    /**
     * Error de autenticación al obtener el token: se informa en el resultado, como en los servicios SOAP.
     */
    public function testAuthenticationErrorInResult(): void
    {
        $sender = new GreSender(function (): CpeApiInterface {
            throw new ApiException('[401] Unauthorized', 401);
        });

        /**@var $result SummaryResult */
        $result = $sender->send('20600055519-09-T001-1', '<DespatchAdvice/>');
        $status = $sender->getStatus('a.b.c');

        $this->assertFalse($result->isSuccess());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_CODE, $result->getError()->getCode());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_API_MSG, $result->getError()->getMessage());
        $this->assertFalse($status->isSuccess());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_CODE, $status->getError()->getCode());
    }

    public function testAuthenticationBadRequestInResult(): void
    {
        $sender = new GreSender(function (): CpeApiInterface {
            throw new ApiException('[400] invalid_grant', 400);
        });

        $result = $sender->send('20600055519-09-T001-1', '<DespatchAdvice/>');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('API', $result->getError()->getCode());
        $this->assertSame('[400] invalid_grant', $result->getError()->getMessage());
    }

    /**
     * Respuesta real de SUNAT con credenciales inválidas.
     */
    public function testAccessDeniedIsUnauthorized(): void
    {
        $sender = new GreSender(function (): CpeApiInterface {
            throw new ApiException('[400] Bad Request', 400, [], '{"error_description":"Error en la autenticacion del usuario.","error":"access_denied"}');
        });

        $error = $sender->getStatus('a.b.c')->getError();

        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_CODE, $error->getCode());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_API_MSG, $error->getMessage());
    }

    /**
     * HTTP 401 del API ya autenticado (token vencido o rechazado).
     */
    public function testUnauthorizedApiCalls(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('enviarCpe')->andThrow(new ApiException('[401] Unauthorized', 401));
        $api->shouldReceive('consultarEnvio')->andThrow(new ApiException('[401] Unauthorized', 401));
        $sender = new GreSender($api);

        $result = $sender->send('20600055519-09-T001-1', '<DespatchAdvice/>');
        $status = $sender->getStatus('a.b.c');

        $this->assertFalse($result->isSuccess());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_CODE, $result->getError()->getCode());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_API_MSG, $result->getError()->getMessage());
        $this->assertFalse($status->isSuccess());
        $this->assertSame(CustomErrorCodes::UNAUTHORIZED_CODE, $status->getError()->getCode());
    }

    /**
     * Sin respuesta del API: mismo código que un error de transporte SOAP.
     */
    public function testConnectionErrorInResult(): void
    {
        $request = new Request('POST', 'https://api-cpe.sunat.gob.pe');
        $previous = new ConnectException('cURL error 28: Operation timed out', $request);
        $sender = new GreSender(function () use ($previous): CpeApiInterface {
            throw new ApiException('[0] '.$previous->getMessage(), 0, null, null, $previous);
        });

        foreach ([$sender->send('20600055519-09-T001-1', '<DespatchAdvice/>'), $sender->getStatus('a.b.c')] as $result) {
            $this->assertFalse($result->isSuccess());
            $this->assertSame(CustomErrorCodes::CONNECTION_CODE, $result->getError()->getCode());
            $this->assertStringContainsString('timed out', $result->getError()->getMessage());
        }
    }

    /**
     * Con respuesta HTTP, aunque no tenga contenido, no es un error de conexión.
     */
    public function testServerErrorWithEmptyBodyIsNotConnectionError(): void
    {
        $previous = new ConnectException('Bad gateway', new Request('POST', 'https://api-cpe.sunat.gob.pe'));
        $sender = new GreSender(function () use ($previous): CpeApiInterface {
            throw new ApiException('[502] Bad gateway', 502, [], '', $previous);
        });

        $this->assertSame('API', $sender->send('20600055519-09-T001-1', '<DespatchAdvice/>')->getError()->getCode());
    }

    public function testValidationErrorWithoutDetails(): void
    {
        $api = Mockery::mock(CpeApiInterface::class);
        $api->shouldReceive('enviarCpe')
            ->andThrow($this->createException(422, CpeErrorValidation::fromArray(['cod' => '422', 'msg' => 'Unprocessable Entity', 'errors' => []])));

        $result = (new GreSender($api))->send('20600055519-09-T001-1', '<DespatchAdvice/>');

        $this->assertSame('API', $result->getError()->getCode());
        $this->assertSame('TEST ERROR', $result->getError()->getMessage());
    }

    public function testImplementsStatusService(): void
    {
        $this->assertInstanceOf(StatusServiceInterface::class, new GreSender(Mockery::mock(CpeApiInterface::class)));
        $this->assertInstanceOf(StatusServiceInterface::class, new ExtService());
    }

    private function createException(int $code, ModelInterface $data): ApiException
    {
        return new ApiException('TEST ERROR', $code, responseObject: $data);
    }
}
