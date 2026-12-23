<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Las credenciales viajan en los mensajes: las url propias deben ser https, salvo en la misma máquina.
 *
 * @internal
 */
final class SecureUrl
{
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    /**
     * @param string $service Nombre del servicio, para el mensaje de error
     *
     * @throws CpeException Si la url no es válida o no es https
     */
    public static function assert(string $url, string $service): void
    {
        $host = parse_url($url, PHP_URL_HOST);
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!is_string($host) || !in_array($scheme, ['https', 'http'], true)) {
            throw new CpeException("La url del $service no es válida: '$url'.");
        }
        if ($scheme === 'http' && !in_array($host, self::LOCAL_HOSTS, true)) {
            throw new CpeException("La url del $service debe ser https: '$url'.");
        }
    }
}
