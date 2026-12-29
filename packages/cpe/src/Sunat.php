<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\DocumentInterface;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Reader\XmlReaderException;

/**
 * Genera, firma y envía comprobantes electrónicos a SUNAT.
 */
final class Sunat implements TicketChecker
{
    private XmlGenerator $generator;

    /**
     * Para uso habitual: {@see Sunat::beta()} o {@see Sunat::production()}.
     */
    public function __construct(
        private readonly Signer $signer,
        private readonly Gateway $gateway,
        ?XmlGenerator $generator = null
    ) {
        $this->generator = $generator ?? new XmlGenerator();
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

        return self::sunat(
            SoapGateway::beta($claveSol, $connection),
            $signer,
            $claveSol,
            $generator,
            $connection,
            $gre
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
        return self::sunat(
            SoapGateway::production($claveSol, $connection),
            $signer,
            $claveSol,
            $generator,
            $connection,
            $gre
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
     * Servicios SOAP de un entorno de SUNAT, con el API de guías si se indican sus credenciales.
     */
    private static function sunat(
        SoapGateway $soap,
        Signer $signer,
        ClaveSol $claveSol,
        ?XmlGenerator $generator,
        ?Connection $connection,
        ?GreCredentials $gre
    ): self {
        return new self(
            $signer,
            $gre !== null ? GreGateway::create($soap, $claveSol, $gre, $connection) : $soap,
            $generator
        );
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
     * @throws XmlReaderException         Si el contenido no es un XML válido, o su versión UBL no está soportada
     */
    public function send(DocumentInterface|SignedDocument|string $document): Result
    {
        $signed = match (true) {
            $document instanceof SignedDocument => $document,
            $document instanceof DocumentInterface => $this->sign($document),
            default => SignedDocument::fromXml($document),
        };

        return ResultMapper::fromSend($this->gateway->send($signed), $signed);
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

        return ResultMapper::fromStatus($this->gateway->status($ticket), $ticket);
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
     * @throws CpeException               Si no identifica un comprobante, o el entorno no tiene consulta de CDR
     * @throws DocumentNoSupportException Si el documento no está soportado
     */
    public function cdr(DocumentInterface|SignedDocument|string $document): Result
    {
        $id = match (true) {
            $document instanceof SignedDocument => DocumentId::parse($document->name),
            $document instanceof DocumentInterface => DocumentId::fromDocument($document),
            default => DocumentId::parse($document),
        };

        return ResultMapper::fromCdr($this->gateway->cdr($id));
    }
}
