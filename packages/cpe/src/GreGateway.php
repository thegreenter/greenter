<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Closure;
use Exception;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Sunat\GRE\Api\AuthApi;
use Greenter\Sunat\GRE\Configuration;
use Greenter\Ws\Api\ApiFactory;
use Greenter\Ws\Api\GreSender;
use Greenter\Ws\Api\InMemoryStore;
use Greenter\Ws\Services\CustomErrorCodes;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;

/**
 * Guías de remisión por el API REST, los demás comprobantes por los servicios SOAP.
 *
 * @internal
 */
final class GreGateway implements Gateway
{
    private readonly ApiFactory $factory;

    public function __construct(
        private readonly Gateway $soap,
        private readonly ClaveSol $claveSol,
        private readonly GreCredentials $credentials,
        ClientInterface $client
    ) {
        $authUrl = $credentials->authUrl ?? $credentials->url ?? Configuration::HOST_SEGURIDAD;
        $this->factory = new ApiFactory(
            new AuthApi($client, (new Configuration())->setHost($authUrl)),
            $client,
            $credentials->tokens ?? new InMemoryStore(),
            $credentials->url ?? Configuration::HOST_CPE
        );
    }

    public static function create(
        Gateway $soap,
        ClaveSol $claveSol,
        GreCredentials $credentials,
        ?Connection $connection
    ): self {
        // Guzzle no tiene límite de espera por defecto: se usa el mismo que en los servicios SOAP.
        $default = max(0, (int)ini_get('default_socket_timeout'));

        return new self($soap, $claveSol, $credentials, new Client([
            'timeout' => $connection?->timeout ?? $default,
            'connect_timeout' => $connection?->connectTimeout ?? $default,
            'verify' => $connection?->caFile ?? true,
        ]));
    }

    public function send(SignedDocument $document): BaseResult
    {
        if (DocumentRoute::for($document->type)->service !== Service::Guia) {
            return $this->soap->send($document);
        }

        try {
            return $this->call(
                static fn (GreSender $sender) => $sender->send($document->name, $document->xml) ?? new SummaryResult()
            );
        } catch (Exception $e) {
            return UnreadableResponse::fill(new SummaryResult(), $e);
        }
    }

    public function status(Ticket $ticket): StatusResult
    {
        if ($ticket->service !== Service::Guia) {
            return $this->soap->status($ticket);
        }

        try {
            return $this->call(static fn (GreSender $sender) => $sender->getStatus($ticket->number));
        } catch (Exception $e) {
            return UnreadableResponse::fill(new StatusResult(), $e);
        }
    }

    public function cdr(DocumentId $id): StatusCdrResult
    {
        return $this->soap->cdr($id);
    }

    /**
     * Si el servicio rechaza el token guardado (HTTP 401, no procesó la operación), lo renueva y repite una vez.
     *
     * @template T of BaseResult
     *
     * @param Closure(GreSender): T $operation
     *
     * @return T
     */
    private function call(Closure $operation): BaseResult
    {
        $result = $operation($this->createSender());
        if (
            $result->getError()?->getCode() === CustomErrorCodes::UNAUTHORIZED_CODE
            && $this->factory->discardToken($this->credentials->clientId)
        ) {
            return $operation($this->createSender());
        }

        return $result;
    }

    /**
     * Uno por operación: el token vence, y la fábrica lo renueva si hace falta.
     */
    private function createSender(): GreSender
    {
        return new GreSender(fn () => $this->factory->create(
            $this->credentials->clientId,
            $this->credentials->clientSecret,
            $this->claveSol->ruc.$this->claveSol->user,
            $this->claveSol->password
        ));
    }
}
