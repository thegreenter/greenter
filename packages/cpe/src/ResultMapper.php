<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\CdrResponse;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\SunatCatalog\ReturnCodes;
use Greenter\SunatCatalog\Source;
use Greenter\Ws\Services\CustomErrorCodes;

/**
 * Convierte las respuestas de `greenter/ws` en un {@see Result}.
 *
 * El estado depende del código de retorno, no del canal: un rechazo puede llegar en el CDR o como un error SOAP,
 * y `BaseResult::isSuccess()` solo indica que hubo respuesta.
 *
 * @internal
 */
final class ResultMapper
{
    private const PENDING_CODE = 98;

    /**
     * Códigos de la consulta de CDR (Manual del programador de SUNAT, anexo 2): 0001 aceptado, 0002 rechazado
     * y 0003 de baja.
     */
    private const CDR_ACCEPTED_CODE = 1;
    private const CDR_REJECTED_CODE = 2;
    private const CDR_VOIDED_CODE = 3;

    public function fromSend(BaseResult $response, SignedDocument $document): Result
    {
        $service = DocumentRoute::for($document->type)->service;
        $number = $response instanceof SummaryResult ? (string)$response->getTicket() : '';
        if ($number !== '') {
            return new Result(
                Status::Pending,
                xml: $document->xml,
                ticket: new Ticket($service, $number)
            );
        }

        return $this->map($response, $service, $document->xml);
    }

    public function fromStatus(StatusResult $response, Ticket $ticket): Result
    {
        if ((int)$response->getCode() === self::PENDING_CODE) {
            return new Result(Status::Pending, ticket: $ticket);
        }

        return $this->map($response, $ticket->service, ticket: $ticket);
    }

    public function fromCdr(StatusCdrResult $response): Result
    {
        $code = (string)$response->getCode();
        if ($response->getCdrResponse() !== null || $response->getError() !== null || $code === '') {
            return $this->map($response, Service::Factura);
        }

        $message = (string)$response->getMessage();

        return match ((int)$code) {
            self::CDR_ACCEPTED_CODE => new Result(Status::Accepted),
            // Solo se da de baja un comprobante aceptado.
            self::CDR_VOIDED_CODE => new Result(Status::Accepted, observations: array_filter([$message])),
            self::CDR_REJECTED_CODE => new Result(Status::Rejected, error: $this->createError($code, $message)),
            // Sin CDR: todavía no está disponible.
            0, self::PENDING_CODE => new Result(
                Status::Failed,
                error: $this->createError(CustomErrorCodes::CDR_NOTFOUND_CODE, $message)
            ),
            default => new Result(Status::Failed, error: $this->createError($code, $message)),
        };
    }

    private function map(BaseResult $response, Service $service, ?string $xml = null, ?Ticket $ticket = null): Result
    {
        $cdr = $response instanceof BillResult ? $response->getCdrResponse() : null;
        $cdrZip = $response instanceof BillResult ? $response->getCdrZip() : null;

        // CdrResponse::isAccepted() también es true sin código: se exige que sea numérico.
        if ($cdr !== null && ctype_digit((string)$cdr->getCode()) && $cdr->isAccepted()) {
            return new Result(Status::Accepted, $xml, $cdr, $cdrZip, $ticket, observations: $cdr->getNotes() ?? []);
        }

        $error = $cdr !== null ? $this->errorFromCdr($cdr, $service) : $this->errorFromResponse($response, $service);

        return new Result($this->statusOf($error), $xml, $cdr, $cdrZip, $ticket, $error, $cdr?->getNotes() ?? []);
    }

    private function statusOf(Error $error): Status
    {
        $code = ctype_digit($error->code) ? (int)$error->code : 0;

        return $code >= 2000 && $code < 4000 ? Status::Rejected : Status::Failed;
    }

    private function errorFromCdr(CdrResponse $cdr, Service $service): Error
    {
        $code = (string)$cdr->getCode();

        return $this->createError($code, (string)$cdr->getDescription(), $service);
    }

    private function errorFromResponse(BaseResult $response, Service $service): Error
    {
        $error = $response->getError();
        $code = (string)$error?->getCode();
        if ($code === '' && $response instanceof StatusResult) {
            $code = (string)$response->getCode();
            // Procesado, pero sin CDR ni error.
            $code = ctype_digit($code) && (int)$code === 0 ? '' : $code;
        }

        $message = (string)$error?->getMessage();
        if ($message === '' && $response instanceof StatusCdrResult) {
            $message = (string)$response->getMessage();
        }

        return $this->createError($code, $message, $service, $error?->getHttpStatus());
    }

    /**
     * Si SUNAT solo informa el código (el mensaje está vacío, o es el mismo código), usa la descripción de su catálogo.
     */
    private function createError(
        string $code,
        string $message,
        Service $service = Service::Factura,
        ?int $httpStatus = null
    ): Error {
        if ($message === '' || ctype_digit($message)) {
            $message = ctype_digit($code)
                ? $this->describe($code, $service)
                : 'SUNAT no informó el resultado del comprobante.';
        }

        return new Error($code !== '' ? $code : CustomErrorCodes::CDR_NOTFOUND_CODE, $message, $httpStatus);
    }

    private function describe(string $code, Service $service): string
    {
        // Las guías tienen descripciones propias para algunos códigos.
        $codes = new ReturnCodes($service === Service::Guia ? Source::Gre : Source::Cpe);

        return $codes->getMessage($code) ?? "SUNAT respondió con el código $code, sin descripción.";
    }
}
