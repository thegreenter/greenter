<?php

declare(strict_types=1);

namespace Greenter\Ws\Api;

use DateInterval;
use DateTime;
use Exception;
use Greenter\Services\Api\BasicToken;
use Greenter\Services\Api\TokenStoreInterface;
use Greenter\Services\InvalidServiceResponseException;
use Greenter\Sunat\GRE\Api\AuthApiInterface;
use Greenter\Sunat\GRE\Api\CpeApi;
use Greenter\Sunat\GRE\Api\CpeApiInterface;
use Greenter\Sunat\GRE\ApiException;
use Greenter\Sunat\GRE\Configuration;
use GuzzleHttp\ClientInterface;

class ApiFactory
{
    /**
     * Vigencia (segundos) asumida cuando SUNAT no informa `expires_in`.
     */
    private const DEFAULT_TOKEN_TTL = 3600;

    private AuthApiInterface $api;
    private ClientInterface $client;
    private TokenStoreInterface $store;
    private ?string $cpeEndpoint;

    /**
     * @param AuthApiInterface $api
     * @param ClientInterface $client
     * @param TokenStoreInterface $store
     * @param string|null $endpoint
     */
    public function __construct(
        AuthApiInterface $api,
        ClientInterface $client,
        TokenStoreInterface $store,
        ?string $endpoint
    )
    {
        $this->api = $api;
        $this->client = $client;
        $this->store = $store;
        $this->cpeEndpoint = $endpoint;
    }

    /**
     * @throws ApiException
     * @throws Exception
     */
    public function create(?string $clientId, ?string $secret, ?string $user, ?string $password): CpeApiInterface
    {
        $token = $this->getToken($clientId, $secret, $user, $password);

        $config = (new Configuration())
            ->setAccessToken($token);

        return new CpeApi(
            $this->client,
            $config->setHost($this->cpeEndpoint ?? Configuration::HOST_CPE)
        );
    }

    /**
     * @throws Exception
     */
    private function getToken(?string $clientId, ?string $secret, ?string $user, ?string $password): string
    {
        $tokenData = $this->store->get($clientId);
        $cached = $tokenData?->getValue();
        if (
            $tokenData !== null && $cached !== null && $cached !== ''
            && $tokenData->getExpire() > $this->addSeconds(new DateTime(), 600)
        ) {
            return $cached;
        }

        // gre-api 2.0: parámetros string, un valor vacío lanza InvalidArgumentException
        $result = $this->api->getToken(
            'password',
            'https://api-cpe.sunat.gob.pe',
            (string)$clientId,
            (string)$secret,
            (string)$user,
            (string)$password
        );

        $token = $result->getAccessToken();
        if (empty($token)) {
            throw new InvalidServiceResponseException('Cliente No autorizado');
        }

        $expire = $this->addSeconds(new DateTime(), $this->getTokenTtl($result->getExpiresIn()));
        $this->store->set($clientId, new BasicToken($token, $expire));

        return $token;
    }

    /**
     * SUNAT puede omitir `expires_in` (issue #250): se usa la vigencia por defecto.
     */
    private function getTokenTtl(?int $expiresIn): int
    {
        return $expiresIn !== null && $expiresIn > 0 ? $expiresIn : self::DEFAULT_TOKEN_TTL;
    }

    /**
     * @throws Exception
     */
    private function addSeconds(DateTime $time, int $seconds): DateTime
    {
        return $time->add(new DateInterval('PT'.$seconds.'S'));
    }
}
