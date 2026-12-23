<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Closure;
use DateTime;
use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\Connection;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\GreCredentials;
use Greenter\Cpe\GreGateway;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Model\Client\Client as ModelClient;
use Greenter\Model\Company\Company;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Shipment;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class SunatGreTest extends TestCase
{
    use CpeTestTrait;

    /** Servicio de pruebas público de Nubefact. */
    private const TEST_URL = 'https://gre-test.nubefact.com/v1';

    /**
     * @var array<array{request: Request}>
     */
    private array $history = [];

    public function testSendAndStatus(): void
    {
        $sunat = $this->gre([
            self::token(),
            self::json(['numTicket' => 'a-b-c', 'fecRecepcion' => '2026-12-23T10:00:00']),
            self::json(['codRespuesta' => '98', 'indCdrGenerado' => '0']),
            self::json(['codRespuesta' => '0', 'indCdrGenerado' => '1', 'arcCdr' => base64_encode(self::cdrZip('0'))]),
        ]);

        $sent = $sunat->send($this->document('DespatchStore'));
        $this->assertSame(Status::Pending, $sent->status);
        $this->assertSame('gre:a-b-c', (string)$sent->ticket);
        $this->assertNotEmpty($sent->xml);

        $this->assertSame(Status::Pending, $sunat->status($sent->ticket)->status);
        $result = $sunat->status('gre:a-b-c');
        $this->assertSame(Status::Accepted, $result->status);
        $this->assertNotEmpty($result->cdrZip);

        $urls = array_map(static fn (array $call) => (string)$call['request']->getUri(), $this->history);
        // El token se pide una sola vez.
        $this->assertCount(4, $urls);
        $this->assertStringStartsWith('https://api-seguridad.sunat.gob.pe/v1/clientessol/id/', $urls[0]);
        $this->assertStringStartsWith('https://api-cpe.sunat.gob.pe/v1/', $urls[1]);
        parse_str((string)$this->history[0]['request']->getBody(), $form);
        $this->assertSame('20123456789MODDATOS', $form['username']);
        $this->assertSame('Bearer t1', $this->history[1]['request']->getHeaderLine('Authorization'));
    }

    /**
     * Un proceso de larga duración no reutiliza un token vencido.
     */
    public function testExpiredTokenIsRenewed(): void
    {
        $pending = self::json(['codRespuesta' => '98', 'indCdrGenerado' => '0']);
        $sunat = $this->gre([self::token('t1', 60), $pending, self::token('t2'), $pending]);

        $sunat->status('gre:a');
        $sunat->status('gre:a');

        $this->assertSame('Bearer t2', $this->history[3]['request']->getHeaderLine('Authorization'));
    }

    /**
     * @dataProvider httpStatusProvider
     */
    public function testHttpErrors(int $status, ErrorType $type, bool $retryable): void
    {
        $result = $this->gre([self::token(), new Response($status, [], 'x')])->status('gre:a-b-c');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame($type, $result->error->type);
        $this->assertSame($retryable, $result->error->retryable);
        $this->assertStringContainsString((string)$status, $result->error->message);
    }

    public function httpStatusProvider(): iterable
    {
        foreach ([400, 403, 404, 409, 413, 422] as $status) {
            yield (string)$status => [$status, ErrorType::Request, false];
        }
        // El último responde 200 sin JSON.
        foreach ([408, 429, 500, 502, 503, 200] as $status) {
            yield (string)$status => [$status, ErrorType::Service, true];
        }
    }

    /**
     * SUNAT invalidó el token guardado: se pide otro y se repite la operación, una sola vez.
     */
    public function testRejectedTokenIsRenewed(): void
    {
        $ticket = self::json(['numTicket' => 'a-b-c']);
        $sunat = $this->gre([self::token('t1'), $ticket, new Response(401), self::token('t2'), $ticket]);
        $document = $this->document('DespatchStore');

        $sunat->send($document);
        $result = $sunat->send($document);

        $this->assertSame(Status::Pending, $result->status);
        $this->assertSame('Bearer t2', $this->history[4]['request']->getHeaderLine('Authorization'));
    }

    public function testRejectedTokenIsRenewedOnlyOnce(): void
    {
        $result = $this->gre([self::token('t1'), new Response(401), self::token('t2'), new Response(401)])->status('gre:a');

        $this->assertSame(ErrorType::Credentials, $result->error->type);
        $this->assertCount(4, $this->history);
    }

    /**
     * @dataProvider statusProvider
     */
    public function testStatusErrors(array $response, Status $status, ErrorType $type, string $code, string $message = ''): void
    {
        $result = $this->gre([self::token(), self::json($response)])->status('gre:a-b-c');

        $this->assertSame($status, $result->status);
        $this->assertSame($type, $result->error->type);
        $this->assertSame($code, $result->error->code);
        $this->assertStringContainsString($message, $result->error->message);
        $this->assertNotEmpty($result->error->message);
    }

    public function statusProvider(): array
    {
        $error = ['codRespuesta' => '99', 'indCdrGenerado' => '0'];

        return [
            'rechazo sin CDR' => [
                $error + ['error' => ['numError' => '2335', 'desError' => 'Alterado']], Status::Rejected, ErrorType::Request, '2335',
            ],
            'rechazo con CDR' => [
                ['codRespuesta' => '99', 'indCdrGenerado' => '1', 'arcCdr' => base64_encode(self::cdrZip('3331', 'Rechazada'))],
                Status::Rejected, ErrorType::Request, '3331',
            ],
            'solo código, descripción de guías' => [
                $error + ['error' => ['numError' => '2108', 'desError' => '']], Status::Rejected, ErrorType::Request, '2108',
                'Presentación fuera de fecha o con',
            ],
            'excepción' => [
                $error + ['error' => ['numError' => '1033', 'desError' => 'Duplicado']], Status::Failed, ErrorType::Request, '1033',
            ],
            'procesado sin CDR' => [['codRespuesta' => '0', 'indCdrGenerado' => '0'], Status::Failed, ErrorType::Service, 'CDR'],
            'CDR ilegible' => [
                ['codRespuesta' => '0', 'indCdrGenerado' => '1', 'arcCdr' => base64_encode('no es un zip')],
                Status::Failed, ErrorType::Service, 'CDR',
            ],
        ];
    }

    /**
     * @dataProvider sendErrorProvider
     */
    public function testSendErrors(array $responses, ErrorType $type): void
    {
        $result = $this->gre($responses)->send($this->document('DespatchStore'));
        // Las credenciales rechazadas no se reintentan.
        $this->assertCount(count($responses), $this->history);

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame($type, $result->error->type, $result->error->code);
        $this->assertNotEmpty($result->error->message);
        $this->assertNotEmpty($result->xml);
    }

    public function sendErrorProvider(): array
    {
        $timeout = new ConnectException('Operation timed out', new Request('POST', 'https://api-cpe.sunat.gob.pe'));

        return [
            'credenciales' => [[self::json(['error' => 'access_denied'], 400)], ErrorType::Credentials],
            'sin token' => [[self::json([])], ErrorType::Service],
            'sin conexión' => [[$timeout], ErrorType::Connection],
            'sin respuesta al envío' => [[self::token(), $timeout], ErrorType::Connection],
            'falla de SUNAT' => [[self::token(), self::json(['cod' => '500', 'msg' => 'Internal Server Error'], 500)], ErrorType::Service],
            'validación' => [
                [self::token(), self::json(['cod' => '422', 'msg' => 'x', 'errors' => [['cod' => '501', 'msg' => 'codCpe']]], 422)],
                ErrorType::Request,
            ],
            'sin ticket' => [[self::token(), self::json([])], ErrorType::Service],
        ];
    }

    public function testOtherDocumentsUseSoap(): void
    {
        $urls = [];
        $sunat = $this->gre([], function (string $url, string $operation) use (&$urls) {
            $urls[] = $url.' '.$operation;

            return match ($operation) {
                'sendBill' => (object)['applicationResponse' => self::cdrZip('0')],
                'getStatus' => (object)['status' => (object)['statusCode' => '98']],
                default => (object)['statusCdr' => (object)['statusCode' => '0011', 'statusMessage' => 'No existe']],
            };
        });

        $this->assertSame(Status::Accepted, $sunat->send($this->document('InvoiceStore'))->status);
        $this->assertSame(Status::Pending, $sunat->status('fe:1')->status);
        $this->assertSame(ErrorType::NotFound, $sunat->cdr('20123456789-01-F001-1')->error->type);
        $this->assertSame(['url-fe sendBill', 'url-fe getStatus', 'url-cdr getStatusCdr'], $urls);
        $this->assertSame([], $this->history);
    }

    public function testBetaNeverUsesProductionApi(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('API de pruebas');

        $this->environment('beta', new GreCredentials('id', 'secret'));
    }

    public function testConnectionOptions(): void
    {
        $connection = new Connection(timeout: 30, connectTimeout: 5, caFile: __FILE__);
        $gateway = self::read($this->environment('production', new GreCredentials('id', 'secret'), $connection), 'gateway');
        $this->assertInstanceOf(GreGateway::class, $gateway);
        $config = self::read(self::read(self::read($gateway, 'factory'), 'client'), 'config');
        $this->assertSame([30, 5, __FILE__], [$config['timeout'], $config['connect_timeout'], $config['verify']]);

        $gateway = self::read($this->environment('beta', new GreCredentials('id', 'secret', url: self::TEST_URL)), 'gateway');
        $config = self::read(self::read(self::read($gateway, 'factory'), 'client'), 'config');
        $this->assertSame((int)ini_get('default_socket_timeout'), $config['timeout']);
        $this->assertTrue($config['verify']);
    }

    /**
     * @dataProvider invalidProvider
     */
    public function testInvalidCredentials(Closure $create, string $message): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage($message);

        $create();
    }

    public function invalidProvider(): array
    {
        return [
            [fn () => new GreCredentials('', 'secret'), 'client_id'],
            [fn () => new GreCredentials('id', ''), 'client_secret'],
            [fn () => new GreCredentials('id', 'secret', url: 'http://gre.example.com'), 'https'],
            [fn () => new GreCredentials('id', 'secret', url: self::TEST_URL, authUrl: 'gre.example.com'), 'url'],
            [fn () => new GreCredentials('id', 'secret', authUrl: self::TEST_URL), 'url'],
        ];
    }

    /**
     * @group integration
     */
    public function testRealSend(): void
    {
        $sunat = $this->environment('beta', new GreCredentials(
            'test-85e5b0ae-255c-4891-a595-0b98c65c9854',
            'test-Hty/M6QshYvPgItX2P0+Kw==',
            url: self::TEST_URL
        ), null, new ClaveSol('20161515648', 'MODDATOS', 'MODDATOS'));
        $despatch = $this->document('DespatchStore');
        $despatch->setEmisor((new Company())->setRuc('20161515648')->setRazonSocial('GREENTER SAC'))
            ->setDestinatario((new ModelClient())->setTipoDoc('6')->setNumDoc('20000000002')->setRazonSocial('EMPRESA DEST 1'))
            ->setProveedor(null)
            ->setComprador(null)
            ->setDocsRelacionados([])
            ->setItems([(new DespatchDetail())->setCantidad(2)->setUnidad('ZZ')->setDescripcion('PROD 1')->setCodigo('PROD1')])
            ->setEnvio((new Shipment())
                ->setCodMotivo('01')
                ->setIndicadores(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L'])
                ->setModalidad('02')
                ->setFechaTraslado(new DateTime())
                ->setPesoTotal(12.5)
                ->setUnidadPeso('KGM')
                ->setLlegada(new Location('150101', 'AV LIMA'))
                ->setPartida(new Location('150203', 'AV ITALIA')));

        $sent = $sunat->send($despatch);
        $this->assertSame(Status::Pending, $sent->status, $sent->error?->code.' '.$sent->error?->message);

        $result = $sunat->status((string)$sent->ticket);
        $this->assertContains($result->status, [Status::Accepted, Status::Pending], $result->error?->code.' '.$result->error?->message);
    }

    /**
     * SUNAT real, con credenciales inexistentes.
     *
     * @group integration
     */
    public function testRealServiceRejectsCredentials(): void
    {
        $result = $this->environment('production', new GreCredentials('no-existe', 'secret'))->status('gre:a-b-c');

        $this->assertSame(ErrorType::Credentials, $result->error->type, $result->error->code.' '.$result->error->message);
    }

    /**
     * Producción con respuestas simuladas.
     */
    private function gre(array $responses, ?Closure $soap = null): Sunat
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new Sunat(Certificate::fromPem(self::pem()), new GreGateway(
            self::read($this->sunat($soap ?? fn () => $this->fail('No debe usar SOAP')), 'gateway'),
            new ClaveSol('20123456789', 'MODDATOS', 'moddatos'),
            new GreCredentials('id', 'secret'),
            new Client(['handler' => $stack])
        ));
    }

    private function environment(
        string $name,
        GreCredentials $gre,
        ?Connection $connection = null,
        ?ClaveSol $claveSol = null
    ): Sunat {
        return Sunat::$name(
            Certificate::fromPem(self::pem()),
            $claveSol ?? new ClaveSol('20000000001', 'MODDATOS', 'moddatos'),
            connection: $connection,
            gre: $gre
        );
    }

    private static function token(string $token = 't1', int $expires = 3600): Response
    {
        return self::json(['access_token' => $token, 'token_type' => 'JWT', 'expires_in' => $expires]);
    }

    private static function json(array $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], (string)json_encode((object)$data));
    }

    /**
     * @return mixed
     */
    private static function read(object $object, string $name)
    {
        return (new ReflectionProperty($object, $name))->getValue($object);
    }
}
