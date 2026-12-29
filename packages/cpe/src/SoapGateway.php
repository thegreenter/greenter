<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Closure;
use Exception;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\ConsultCdrService;
use Greenter\Ws\Services\ExtService;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SummarySender;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Ws\Services\WsClientInterface;
use Greenter\Ws\Services\WsdlProvider;

/**
 * Servicios SOAP de SUNAT o de un OSE, con un cliente por endpoint.
 *
 * @internal
 */
final class SoapGateway implements Gateway
{
    /**
     * @var array<string, WsClientInterface>
     */
    private array $clients = [];

    /**
     * @param Closure(string, string): WsClientInterface $createClient Crea el cliente de una url y un WSDL, se llama
     *                                                                 en el primer uso
     */
    public function __construct(
        private readonly SoapEndpoints $endpoints,
        private readonly Closure $createClient
    ) {
    }

    public static function beta(ClaveSol $claveSol, ?Connection $connection = null): self
    {
        return self::create($claveSol->ruc.$claveSol->user, $claveSol->password, $connection, new SoapEndpoints(
            factura: SunatEndpoints::FE_BETA,
            otrosCpe: SunatEndpoints::RETENCION_BETA
        ));
    }

    public static function production(ClaveSol $claveSol, ?Connection $connection = null): self
    {
        return self::create($claveSol->ruc.$claveSol->user, $claveSol->password, $connection, new SoapEndpoints(
            factura: SunatEndpoints::FE_PRODUCCION,
            otrosCpe: SunatEndpoints::RETENCION_PRODUCCION,
            cdr: SunatEndpoints::FE_CONSULTA_CDR
        ));
    }

    /**
     * @throws CpeException Si algún dato no es válido
     */
    public static function ose(string $url, string $user, string $password, ?Connection $connection = null): self
    {
        SecureUrl::assert($url, 'OSE');
        if ($user === '' || $password === '') {
            throw new CpeException('El usuario y la contraseña del OSE son obligatorios.');
        }

        return self::create($user, $password, $connection, new SoapEndpoints(factura: $url, otrosCpe: $url));
    }

    public function send(SignedDocument $document): BaseResult
    {
        $sender = $document->type->usesTicket() ? new SummarySender() : new BillSender();
        $sender->setClient($this->getClient($document->type->service()));

        try {
            return $sender->send($document->name, $document->xml) ?? new BaseResult();
        } catch (Exception $e) {
            return UnreadableResponse::fill(new BaseResult(), $e);
        }
    }

    public function status(Ticket $ticket): StatusResult
    {
        $service = new ExtService();
        $service->setClient($this->getClient($ticket->service));

        try {
            return $service->getStatus($ticket->number);
        } catch (Exception $e) {
            return UnreadableResponse::fill(new StatusResult(), $e);
        }
    }

    public function cdr(DocumentId $id): StatusCdrResult
    {
        $endpoint = $this->endpoints->cdr
            ?? throw new CpeException('La consulta de CDR solo está disponible en producción de SUNAT.');
        $service = new ConsultCdrService();
        $service->setClient($this->createClient($endpoint, WsdlProvider::getConsultPath()));

        try {
            return $service->getStatusCdr($id->ruc, $id->type, $id->series, $id->number);
        } catch (Exception $e) {
            return UnreadableResponse::fill(new StatusCdrResult(), $e);
        }
    }

    private static function create(
        string $user,
        string $password,
        ?Connection $connection,
        SoapEndpoints $endpoints
    ): self
    {
        $connection ??= new Connection();

        return new self(
            $endpoints,
            static function (string $endpoint, string $wsdl) use ($user, $password, $connection): WsClientInterface {
                $client = SoapClient::createSecure(
                    $wsdl,
                    $connection->caFile !== null ? ['cafile' => $connection->caFile] : [],
                    $connection->connectTimeout !== null ? ['connection_timeout' => $connection->connectTimeout] : []
                );
                $client->setTimeout($connection->timeout);
                $client->setService($endpoint);
                $client->setCredentials($user, $password);

                return $client;
            }
        );
    }

    private function getClient(Service $service): WsClientInterface
    {
        $endpoint = $this->endpoints->of($service) ?? throw new DocumentNoSupportException(
            $service === Service::Guia
                ? 'Las guías de remisión se envían a otro servicio de SUNAT: indicar sus credenciales'
                    .' con el parámetro `gre` de Sunat::production() o Sunat::beta().'
                : "El servicio '{$service->name}' no está disponible."
        );

        return $this->createClient($endpoint, WsdlProvider::getBillPath());
    }

    private function createClient(string $endpoint, string $wsdl): WsClientInterface
    {
        return $this->clients[$endpoint] ??= ($this->createClient)($endpoint, $wsdl);
    }
}
