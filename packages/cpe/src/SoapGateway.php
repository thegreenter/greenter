<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Closure;
use Exception;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\Error as WsError;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\ConsultCdrService;
use Greenter\Ws\Services\CustomErrorCodes;
use Greenter\Ws\Services\ExtService;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SummarySender;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Ws\Services\WsClientInterface;
use Greenter\Ws\Services\WsdlProvider;

/**
 * Servicios SOAP de SUNAT, con un cliente por endpoint.
 *
 * @internal
 */
final class SoapGateway implements Gateway
{
    /**
     * Clave del endpoint de consulta de CDR, no recibe comprobantes.
     */
    public const CDR = 'cdr';

    /**
     * @var array<string, WsClientInterface>
     */
    private array $clients = [];

    /**
     * @param array<string, string>                      $endpoints    Url por servicio ({@see Service} y `CDR`)
     * @param Closure(string, string): WsClientInterface $createClient Crea el cliente de una url y un WSDL, se llama
     *                                                                 en el primer uso
     */
    public function __construct(
        private readonly array $endpoints,
        private readonly Closure $createClient
    ) {
    }

    public static function beta(ClaveSol $claveSol): self
    {
        return self::create($claveSol, [
            Service::Factura->value => SunatEndpoints::FE_BETA,
            Service::OtrosCpe->value => SunatEndpoints::RETENCION_BETA,
        ]);
    }

    public static function production(ClaveSol $claveSol): self
    {
        return self::create($claveSol, [
            Service::Factura->value => SunatEndpoints::FE_PRODUCCION,
            Service::OtrosCpe->value => SunatEndpoints::RETENCION_PRODUCCION,
            self::CDR => SunatEndpoints::FE_CONSULTA_CDR,
        ]);
    }

    public function send(SignedDocument $document): BaseResult
    {
        $route = DocumentRoute::for($document->type);
        $sender = $route->usesTicket ? new SummarySender() : new BillSender();
        $sender->setClient($this->getClient($route->service));

        try {
            return $sender->send($document->name, $document->xml) ?? new BaseResult();
        } catch (Exception $e) {
            return $this->unreadable(new BaseResult(), $e);
        }
    }

    public function status(Ticket $ticket): StatusResult
    {
        $service = new ExtService();
        $service->setClient($this->getClient($ticket->service));

        try {
            return $service->getStatus($ticket->number);
        } catch (Exception $e) {
            return $this->unreadable(new StatusResult(), $e);
        }
    }

    public function cdr(DocumentId $id): StatusCdrResult
    {
        $endpoint = $this->endpoints[self::CDR]
            ?? throw new CpeException('La consulta de CDR solo está disponible en producción.');
        $service = new ConsultCdrService();
        $service->setClient($this->createClient($endpoint, WsdlProvider::getConsultPath()));

        try {
            return $service->getStatusCdr($id->ruc, $id->type, $id->series, $id->number);
        } catch (Exception $e) {
            return $this->unreadable(new StatusCdrResult(), $e);
        }
    }

    /**
     * @param array<string, string> $endpoints
     */
    private static function create(ClaveSol $claveSol, array $endpoints): self
    {
        return new self(
            $endpoints,
            static function (string $endpoint, string $wsdl) use ($claveSol): WsClientInterface {
                $client = new SoapClient($wsdl);
                $client->setService($endpoint);
                $client->setCredentials($claveSol->ruc.$claveSol->user, $claveSol->password);

                return $client;
            }
        );
    }

    private function getClient(Service $service): WsClientInterface
    {
        $endpoint = $this->endpoints[$service->value] ?? throw new DocumentNoSupportException(
            "El servicio '{$service->name}' no está disponible: el envío de este documento aún no está soportado."
        );

        return $this->createClient($endpoint, WsdlProvider::getBillPath());
    }

    private function createClient(string $endpoint, string $wsdl): WsClientInterface
    {
        return $this->clients[$endpoint] ??= ($this->createClient)($endpoint, $wsdl);
    }

    /**
     * SUNAT respondió, pero el CDR o el estado no se pueden leer (zip dañado, XML inválido, formato inesperado).
     * El comprobante pudo haberse recibido: se informa en el resultado, que conserva el XML enviado.
     *
     * @template T of BaseResult
     *
     * @param T $result
     *
     * @return T
     */
    private function unreadable(BaseResult $result, Exception $e): BaseResult
    {
        $result->setError(new WsError(
            CustomErrorCodes::CDR_NOTFOUND_CODE,
            'No se pudo leer la respuesta de SUNAT: '.$e->getMessage()
        ));

        return $result;
    }
}
