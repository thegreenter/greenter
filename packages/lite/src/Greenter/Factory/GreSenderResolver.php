<?php

declare(strict_types=1);

namespace Greenter\Factory;

use Greenter\Ws\Api\ApiFactory;
use Greenter\Ws\Api\GreSender;
use Greenter\Processor\SenderResolverInterface;
use Greenter\Services\SenderInterface;

/**
 * Servicio de envío del API REST de SUNAT (guía de remisión electrónica).
 */
final class GreSenderResolver implements SenderResolverInterface
{
    private ApiFactory $factory;
    private array $credentials;

    /**
     * @param ApiFactory $factory
     * @param array $credentials client_id, client_secret, username y password
     */
    public function __construct(ApiFactory $factory, array $credentials)
    {
        $this->factory = $factory;
        $this->credentials = $credentials;
    }

    /**
     * El token de acceso se obtiene en el primer envío o consulta; si falla, el error se informa en el resultado.
     *
     * @return GreSender
     */
    public function find(string $docClass): SenderInterface
    {
        $factory = $this->factory;
        $credentials = $this->credentials;

        return new GreSender(static fn () => $factory->create(
            $credentials['client_id'] ?? null,
            $credentials['client_secret'] ?? null,
            $credentials['username'] ?? null,
            $credentials['password'] ?? null
        ));
    }
}
