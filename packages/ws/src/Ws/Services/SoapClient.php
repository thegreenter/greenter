<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 03/10/2017
 * Time: 09:47 AM.
 */

declare(strict_types=1);

namespace Greenter\Ws\Services;

use Greenter\Ws\Header\WSSESecurityHeader;
use SoapFault;

/**
 * Class SoapClient.
 */
class SoapClient extends \SoapClient implements WsClientInterface
{
    private ?int $timeout = null;

    /**
     * SoapClient constructor.
     *
     * La conexión verifica el certificado TLS del servidor. Para otras opciones TLS (ejm: `cafile`)
     * use {@see SoapClient::createSecure()}, o envíe su propio `stream_context` en `$parameters`.
     *
     * @param string $wsdl       Url of WSDL, por defecto el WSDL local de billService
     * @param array  $parameters Soap's parameters
     *
     * @throws SoapFault
     */
    public function __construct(?string $wsdl = '', array $parameters = [])
    {
        if (empty($wsdl)) {
            $wsdl = WsdlProvider::getBillPath();
        }
        if (!isset($parameters['stream_context'])) {
            $parameters += self::secureParameters();
        }

        parent::__construct($wsdl, $parameters);
    }

    /**
     * Crea un cliente que verifica el certificado TLS del servidor con opciones ssl adicionales.
     *
     * @param string $wsdl       Url of WSDL, por defecto el WSDL local de billService
     * @param array  $sslOptions Opciones ssl adicionales del stream context, ejm: ['cafile' => '/path/cacert.pem']
     * @param array  $parameters Soap's parameters adicionales
     *
     * @throws SoapFault
     */
    public static function createSecure(string $wsdl = '', array $sslOptions = [], array $parameters = []): self
    {
        return new self($wsdl, array_merge($parameters, self::secureParameters($sslOptions)));
    }

    /**
     * Parámetros SOAP con verificación TLS del servidor habilitada.
     *
     * @param array $sslOptions Opciones ssl adicionales del stream context, ejm: ['cafile' => '/path/cacert.pem']
     *
     * @return array
     */
    public static function secureParameters(array $sslOptions = []): array
    {
        return [
            'stream_context' => stream_context_create([
                'ssl' => array_merge([
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ], $sslOptions),
            ]),
        ];
    }

    /**
     * @param string $user
     * @param string $password
     */
    public function setCredentials(?string $user, ?string $password)
    {
        $this->__setSoapHeaders(new WSSESecurityHeader($user, $password));
    }

    /**
     * Set Url of Service.
     *
     * @param string $url
     */
    public function setService(?string $url)
    {
        $this->__setLocation($url);
    }

    /**
     * Segundos de espera de la respuesta, por defecto `default_socket_timeout` de PHP.
     *
     * La opción `connection_timeout` solo limita el tiempo para conectar. También se aplica a la conexión abierta por una
     * llamada anterior.
     */
    public function setTimeout(?int $seconds): void
    {
        $this->timeout = $seconds;

        $socket = $this->getOpenSocket();
        if ($socket !== null) {
            stream_set_timeout($socket, $seconds ?? (int)ini_get('default_socket_timeout'));
        }
    }

    /**
     * @param string $function
     * @param mixed $arguments
     *
     * @return mixed
     */
    public function call($function, $arguments)
    {
        if ($this->timeout === null) {
            return $this->__soapCall($function, $arguments);
        }

        // ext-soap no tiene una opción para la espera de la respuesta, solo usa esta configuración.
        $previous = ini_set('default_socket_timeout', (string)$this->timeout);
        try {
            return $this->__soapCall($function, $arguments);
        } finally {
            if ($previous !== false) {
                ini_set('default_socket_timeout', $previous);
            }
        }
    }

    /**
     * Conexión que \SoapClient reutiliza entre llamadas. PHP fija su tiempo de espera al abrirla, y solo la expone en
     * una propiedad privada.
     *
     * @return resource|null
     */
    private function getOpenSocket()
    {
        if (!property_exists(\SoapClient::class, 'httpsocket')) {
            return null;
        }

        $socket = (new \ReflectionProperty(\SoapClient::class, 'httpsocket'))->getValue($this);

        return is_resource($socket) ? $socket : null;
    }
}
