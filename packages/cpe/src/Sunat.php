<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Closure;
use Greenter\Model\DocumentInterface;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\XmlUtils\InvalidXmlException;

/**
 * Genera, firma y envía comprobantes electrónicos a SUNAT.
 */
final class Sunat
{
    private ResultMapper $results;
    private XmlGenerator $generator;

    /**
     * @var Closure(int): void
     */
    private Closure $sleep;

    /**
     * Para uso habitual: {@see Sunat::beta()} o {@see Sunat::production()}.
     *
     * @param (Closure(int): void)|null $sleep Pausa de `wait()`, recibe los segundos
     */
    public function __construct(
        private readonly Signer $signer,
        private readonly Gateway $gateway,
        ?XmlGenerator $generator = null,
        ?Closure $sleep = null
    ) {
        $this->generator = $generator ?? new XmlGenerator();
        $this->sleep = $sleep ?? static function (int $seconds): void {
            sleep($seconds);
        };
        $this->results = new ResultMapper();
    }

    /**
     * Entorno de pruebas de SUNAT, los comprobantes no tienen validez tributaria.
     *
     * @param Signer              $signer Certificado del emisor ({@see Certificate}) o un firmador propio
     * @param GreCredentials|null $gre    Para enviar guías. SUNAT no tiene un API de pruebas, requiere la url de otro
     *
     * @throws CpeException Si las credenciales de guías no indican una url
     */
    public static function beta(
        Signer $signer,
        ClaveSol $claveSol,
        ?XmlGenerator $generator = null,
        ?Connection $connection = null,
        ?GreCredentials $gre = null
    ): self {
        if ($gre !== null && $gre->url === null) {
            throw new CpeException('SUNAT no tiene un API de pruebas para guías: indicar la url de uno en GreCredentials.');
        }

        $gateway = SoapGateway::beta($claveSol, $connection);

        return new self(
            $signer,
            $gre !== null ? GreGateway::create($gateway, $claveSol, $gre, $connection) : $gateway,
            $generator
        );
    }

    /**
     * Entorno de producción, los comprobantes tienen validez tributaria.
     *
     * @param Signer              $signer Certificado del emisor ({@see Certificate}) o un firmador propio
     * @param GreCredentials|null $gre    Para enviar guías de remisión
     */
    public static function production(
        Signer $signer,
        ClaveSol $claveSol,
        ?XmlGenerator $generator = null,
        ?Connection $connection = null,
        ?GreCredentials $gre = null
    ): self {
        $gateway = SoapGateway::production($claveSol, $connection);

        return new self(
            $signer,
            $gre !== null ? GreGateway::create($gateway, $claveSol, $gre, $connection) : $gateway,
            $generator
        );
    }

    /**
     * Operador de servicios electrónicos (OSE), o cualquier servicio compatible con `billService` de SUNAT.
     *
     * Todos los comprobantes se envían a la misma url, excepto las guías: enviarlas con {@see Sunat::production()}.
     * No tiene consulta de CDR ({@see Sunat::cdr()}).
     *
     * @param Signer $signer Certificado del emisor ({@see Certificate}) o un firmador propio
     * @param string $url    Url del servicio que indica el OSE, sin `?wsdl`. Debe ser https, salvo en localhost
     * @param string $user   Usuario completo que indica el OSE, no se le agrega el RUC
     *
     * @throws CpeException Si algún dato no es válido
     */
    public static function ose(
        Signer $signer,
        string $url,
        string $user,
        string $password,
        ?XmlGenerator $generator = null,
        ?Connection $connection = null
    ): self {
        return new self($signer, SoapGateway::ose($url, $user, $password, $connection), $generator);
    }

    /**
     * Genera y firma el XML, sin enviarlo.
     *
     * @throws CpeException               Si faltan datos que identifican al documento
     * @throws DocumentNoSupportException Si el documento no está soportado
     */
    public function sign(DocumentInterface $document): SignedDocument
    {
        return SignedDocument::fromXml($this->signer->sign($this->generator->build($document)));
    }

    /**
     * Envía un comprobante. Si es un modelo, antes genera y firma su XML.
     *
     * @param DocumentInterface|SignedDocument|string $document Modelo, documento firmado o contenido de un XML firmado
     *
     * @throws CpeException               Si faltan datos, o el XML no está firmado
     * @throws DocumentNoSupportException Si el documento no está soportado
     * @throws InvalidXmlException        Si el contenido no es un XML válido, o su versión UBL no está soportada
     */
    public function send(DocumentInterface|SignedDocument|string $document): Result
    {
        $signed = match (true) {
            $document instanceof SignedDocument => $document,
            $document instanceof DocumentInterface => $this->sign($document),
            default => SignedDocument::fromXml($document),
        };

        return $this->results->fromSend($this->gateway->send($signed), $signed);
    }

    /**
     * Consulta un envío pendiente.
     *
     * @param Ticket|string $ticket {@see Result::$ticket}, o su texto (ejm: `fe:1700000000001`)
     *
     * @throws CpeException               Si el texto del ticket no es válido
     * @throws DocumentNoSupportException Si el servicio del ticket no está soportado
     */
    public function status(Ticket|string $ticket): Result
    {
        $ticket = is_string($ticket) ? Ticket::parse($ticket) : $ticket;

        return $this->results->fromStatus($this->gateway->status($ticket), $ticket);
    }

    /**
     * Consulta un envío pendiente hasta que SUNAT lo procese, o se agote el tiempo.
     *
     * Detiene el proceso mientras espera: usarlo en comandos o colas, no en una petición web.
     *
     * @param Ticket|string $ticket   {@see Result::$ticket}, o su texto (ejm: `fe:1700000000001`)
     * @param int           $timeout  Segundos de espera en total. Una consulta ya iniciada no se interrumpe
     * @param int           $interval Segundos entre consultas
     *
     * @return Result El de la última consulta. Si se agotó el tiempo sigue `Pending`, o `Failed` con un error que se
     *                puede reintentar: volver a consultar después
     *
     * @throws CpeException               Si el texto del ticket o los tiempos no son válidos
     * @throws DocumentNoSupportException Si el servicio del ticket no está soportado
     */
    public function wait(Ticket|string $ticket, int $timeout = 60, int $interval = 3): Result
    {
        if ($timeout < 0 || $interval < 1) {
            throw new CpeException('El tiempo de espera no puede ser negativo, y el intervalo debe ser de 1 segundo o más.');
        }

        $remaining = (float)$timeout;
        while (true) {
            $start = microtime(true);
            $result = $this->status($ticket);
            $remaining -= microtime(true) - $start;

            $isFinal = $result->status !== Status::Pending && $result->error?->retryable !== true;
            if ($isFinal || $remaining <= 0) {
                return $result;
            }

            $pause = min($interval, (int)ceil($remaining));
            ($this->sleep)($pause);
            $remaining -= $pause;
        }
    }

    /**
     * Recupera el resultado de un comprobante ya enviado, por ejemplo tras un error de conexión.
     *
     * Solo en producción, y según SUNAT solo para facturas y sus notas (series que empiezan con F). Informa el
     * resultado del envío: si SUNAT responde que después se dio de baja, es `Accepted` con ese aviso en las observaciones.
     *
     * - `Accepted` o `Rejected`: SUNAT lo registró, no volver a enviarlo.
     * - `Failed` con error de tipo {@see ErrorType::NotFound}: no lo registró, se puede enviar.
     *
     * @param DocumentInterface|SignedDocument|string $document Documento, o su nombre (ejm: `20123456789-01-F001-1`)
     *
     * @throws CpeException Si no identifica un comprobante, o el entorno no tiene consulta de CDR
     */
    public function cdr(DocumentInterface|SignedDocument|string $document): Result
    {
        $id = match (true) {
            $document instanceof SignedDocument => DocumentId::parse($document->name),
            $document instanceof DocumentInterface => DocumentId::fromDocument($document),
            default => DocumentId::parse($document),
        };

        return $this->results->fromCdr($this->gateway->cdr($id));
    }
}
