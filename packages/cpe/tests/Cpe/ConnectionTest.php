<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Closure;
use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\Connection;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\SoapEndpoints;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use SoapFault;

class ConnectionTest extends TestCase
{
    use CpeTestTrait;

    private const OSE = 'https://ose.example.com/billService';

    public function testOseReceivesEveryDocumentWithItsCredentials(): void
    {
        $gateway = self::read(Sunat::ose($this->certificate(), self::OSE, 'usuario', 'clave'), 'gateway');
        $client = self::read($gateway, 'createClient')(self::OSE, '');

        $this->assertEquals(new SoapEndpoints(self::OSE, self::OSE), self::read($gateway, 'endpoints'));
        $this->assertSame(self::OSE, $client->__setLocation(self::OSE));
        $header = print_r(self::read($client, '__default_headers', \SoapClient::class), true);
        $this->assertStringContainsString('usuario', $header);
        $this->assertStringContainsString('clave', $header);
    }

    public function testOseHasNoCdrQuery(): void
    {
        $this->expectException(CpeException::class);

        Sunat::ose($this->certificate(), self::OSE, 'usuario', 'clave')->cdr('20123456789-01-F001-1');
    }

    /**
     * El servidor acepta la conexión, pero nunca responde.
     */
    public function testTimeoutIsConnectionError(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $sunat = Sunat::ose(
            $this->certificate(),
            'http://'.stream_socket_get_name($server, false).'/',
            'usuario',
            'clave',
            connection: new Connection(timeout: 1)
        );

        $start = microtime(true);
        $result = $sunat->send($this->document('InvoiceStore'));
        fclose($server);

        $this->assertLessThan(10, microtime(true) - $start);
        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Connection, $result->error->type);
        $this->assertNotEmpty($result->xml);
    }

    /**
     * @dataProvider incompleteResponseProvider
     */
    public function testIncompleteResponseIsRetryable(string $store, Closure $response): void
    {
        $result = $this->sunat($response)->send($this->document($store));

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Service, $result->error->type);
        $this->assertTrue($result->error->retryable);
        $this->assertNotEmpty($result->error->message);
        $this->assertNotEmpty($result->xml);
    }

    public function incompleteResponseProvider(): array
    {
        $truncated = fn () => throw new SoapFault('Client', 'looks like we got no XML document');

        return [
            'factura, sin cuerpo' => ['InvoiceStore', fn () => null],
            'factura, cuerpo a medias' => ['InvoiceStore', $truncated],
            'baja, sin cuerpo' => ['VoidedStore', fn () => null],
            'baja, sin ticket' => ['VoidedStore', fn () => (object)[]],
            'baja, cuerpo a medias' => ['VoidedStore', $truncated],
        ];
    }

    /**
     * @dataProvider localUrlProvider
     */
    public function testHttpIsAllowedOnlyLocally(string $url): void
    {
        $gateway = self::read(Sunat::ose($this->certificate(), $url, 'usuario', 'clave'), 'gateway');

        $this->assertSame($url, self::read($gateway, 'endpoints')->factura);
    }

    public function localUrlProvider(): array
    {
        return [['http://localhost:8080/billService'], ['http://127.0.0.1/'], ['http://[::1]:8080/']];
    }

    /**
     * @dataProvider environmentProvider
     */
    public function testOptionsReachClient(string $environment): void
    {
        $sunat = Sunat::$environment(
            $this->certificate(),
            new ClaveSol('20000000001', 'MODDATOS', 'moddatos'),
            connection: new Connection(timeout: 30, connectTimeout: 5, caFile: __FILE__)
        );
        $client = self::read(self::read($sunat, 'gateway'), 'createClient')(self::OSE, '');

        $this->assertSame(30, self::read($client, 'timeout'));
        $this->assertSame(5, self::read($client, '_connection_timeout', \SoapClient::class));
        $ssl = stream_context_get_options(self::read($client, '_stream_context', \SoapClient::class))['ssl'];
        $this->assertSame(__FILE__, $ssl['cafile']);
        $this->assertTrue($ssl['verify_peer']);
        $this->assertTrue($ssl['verify_peer_name']);
    }

    public function environmentProvider(): array
    {
        return [['beta'], ['production']];
    }

    /**
     * @dataProvider invalidProvider
     */
    public function testInvalidConfiguration(Closure $create, string $message): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage($message);

        $create($this->certificate());
    }

    public function invalidProvider(): array
    {
        return [
            'timeout' => [fn () => new Connection(timeout: 0), '1 segundo'],
            'connectTimeout' => [fn () => new Connection(connectTimeout: -1), '1 segundo'],
            'caFile' => [fn () => new Connection(caFile: '/no/existe.pem'), '/no/existe.pem'],
            'url' => [fn (Certificate $c) => Sunat::ose($c, 'ose.example.com', 'usuario', 'clave'), 'url'],
            'http' => [fn (Certificate $c) => Sunat::ose($c, 'http://ose.example.com/', 'usuario', 'clave'), 'https'],
            'http, parece local' => [
                fn (Certificate $c) => Sunat::ose($c, 'http://localhost@ose.example.com/', 'usuario', 'clave'),
                'https',
            ],
            'usuario' => [fn (Certificate $c) => Sunat::ose($c, self::OSE, '', 'clave'), 'usuario'],
            'contraseña' => [fn (Certificate $c) => Sunat::ose($c, self::OSE, 'usuario', ''), 'contraseña'],
        ];
    }

    private function certificate(): Certificate
    {
        return Certificate::fromPem(self::pem());
    }

    /**
     * @return mixed
     */
    private static function read(object $object, string $name, ?string $class = null)
    {
        return (new ReflectionProperty($class ?? $object, $name))->getValue($object);
    }
}
