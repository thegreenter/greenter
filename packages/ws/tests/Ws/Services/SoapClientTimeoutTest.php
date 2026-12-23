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
}
