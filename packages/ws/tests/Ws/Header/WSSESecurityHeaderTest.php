<?php

declare(strict_types=1);

namespace Tests\Greenter\Ws\Header;

use DOMDocument;
use Greenter\Ws\Header\WSSESecurityHeader;
use PHPUnit\Framework\TestCase;
use SoapClient;

class WSSESecurityHeaderTest extends TestCase
{
    /**
     * @dataProvider providerCredentials
     */
    public function testCredentialsInRequest(string $user, string $password): void
    {
        $doc = new DOMDocument();
        $this->assertTrue($doc->loadXML($this->getRequest($user, $password)));

        $passwords = $doc->getElementsByTagNameNS(WSSESecurityHeader::WSS_NAMESPACE, 'Password');
        $this->assertSame(1, $passwords->length);
        $this->assertSame($password, $passwords->item(0)->textContent);
        $this->assertSame(WSSESecurityHeader::PASSWORD_TYPE, $passwords->item(0)->getAttribute('Type'));

        $users = $doc->getElementsByTagNameNS(WSSESecurityHeader::WSS_NAMESPACE, 'Username');
        $this->assertSame($user, $users->item(0)->textContent);
    }

    public function providerCredentials(): array
    {
        return [
            'simple' => ['20000000001MODDATOS', 'moddatos'],
            'ampersand' => ['20000000001MODDATOS', 'abc&123'],
            'menor y mayor' => ['20000000001MODDATOS', 'a<b>c'],
            'comillas' => ['20000000001MODDATOS', 'a"b\'c'],
            'entidad literal' => ['20000000001MODDATOS', 'a&amp;b'],
            'cierre de etiqueta' => ['20000000001MODDATOS', 'x</o:Password><o:Password>y'],
            'utf-8' => ['20000000001MODDATOS', 'contraseña&ñ'],
            'usuario' => ['20000000001A&B<C', 'moddatos'],
        ];
    }

    private function getRequest(string $user, string $password): string
    {
        $client = new class(null, ['location' => 'http://localhost', 'uri' => 'urn:test']) extends SoapClient {
            public string $request = '';

            public function __doRequest($request, $location, $action, $version, $oneWay = false): ?string
            {
                $this->request = $request;

                return '';
            }
        };
        $client->__setSoapHeaders(new WSSESecurityHeader($user, $password));
        $client->__soapCall('test', []);

        return $client->request;
    }
}
