<?php

declare(strict_types=1);

namespace Tests\Greenter\Ws\Services;

use Greenter\Ws\Services\SoapClient;
use PHPUnit\Framework\TestCase;
use SoapFault;

class SoapClientTimeoutTest extends TestCase
{
    /**
     * El servidor acepta la conexión, pero nunca responde.
     */
    public function testLimitsResponseTime(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $previous = ini_set('default_socket_timeout', '10');
        $client = new SoapClient();
        $client->setService('http://'.stream_socket_get_name($server, false).'/');
        $client->setTimeout(1);

        $start = microtime(true);
        try {
            $client->call('getStatus', ['parameters' => ['ticket' => '1']]);
            $this->fail('Debe agotar la espera');
        } catch (SoapFault $e) {
            $this->assertSame('HTTP', $e->faultcode);
            $this->assertLessThan(5, microtime(true) - $start);
            $this->assertSame('10', ini_get('default_socket_timeout'));
        } finally {
            ini_set('default_socket_timeout', $previous);
            fclose($server);
        }
    }

    /**
     * PHP fija la espera al conectar: debe cambiar también en la conexión que se reutiliza.
     */
    public function testChangesResponseTimeOfOpenConnection(): void
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__.'/../../Resources/keep-alive-server.php'],
            [1 => ['pipe', 'w']],
            $pipes
        );
        $previous = ini_set('default_socket_timeout', '10');

        try {
            $client = new SoapClient();
            $client->setService('http://'.trim((string)fgets($pipes[1])).'/');
            $this->assertSame('1', $this->getConnection($client, 'ok'));

            $client->setTimeout(1);
            $start = microtime(true);
            try {
                $this->getConnection($client, 'slow');
                $this->fail('Debe agotar la espera');
            } catch (SoapFault $e) {
                $this->assertSame('HTTP', $e->faultcode);
                $this->assertLessThan(1.8, microtime(true) - $start);
            }

            // Una conexión abierta con 1 segundo vuelve a la espera por defecto, sin reconectar.
            $this->assertSame('2', $this->getConnection($client, 'ok'));
            $client->setTimeout(null);
            $this->assertSame('2', $this->getConnection($client, 'slow'));
        } finally {
            ini_set('default_socket_timeout', $previous);
            fclose($pipes[1]);
            proc_terminate($process);
            proc_close($process);
        }
    }

    /**
     * @return string Número de la conexión que atendió la llamada
     */
    private function getConnection(SoapClient $client, string $ticket): string
    {
        return $client->call('getStatus', ['parameters' => ['ticket' => $ticket]])->status->statusCode;
    }
}
