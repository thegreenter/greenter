<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Services\Api\TokenStoreInterface;

/**
 * Credenciales del API REST de guías de remisión, se generan en SUNAT Operaciones en Línea (SOL).
 */
final class GreCredentials
{
    /**
     * @param TokenStoreInterface|null $tokens  Dónde guardar el token de acceso para reutilizarlo entre peticiones,
     *                                          por defecto en memoria
     * @param string|null              $url     Url de otro servicio compatible (ejm: de pruebas), por defecto SUNAT
     * @param string|null              $authUrl Url para obtener el token, por defecto la misma que `$url`
     *
     * @throws CpeException Si algún dato no es válido
     */
    public function __construct(
        public readonly string $clientId,
        public readonly string $clientSecret,
        public readonly ?TokenStoreInterface $tokens = null,
        public readonly ?string $url = null,
        public readonly ?string $authUrl = null
    ) {
        if ($clientId === '' || $clientSecret === '') {
            throw new CpeException('El client_id y el client_secret del API de guías son obligatorios.');
        }
        if ($url === null && $authUrl !== null) {
            throw new CpeException('Indicar también la url del API de guías, no solo la del token.');
        }
        foreach (array_filter([$url, $authUrl], is_string(...)) as $value) {
            SecureUrl::assert($value, 'API de guías');
        }
    }
}
