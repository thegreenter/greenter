<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Ws\Services\CustomErrorCodes;

/**
 * Motivo por el que un comprobante no fue aceptado.
 */
final class Error
{
    private const CREDENTIALS_CODES = [101, 102, 103, 104, 105, 106, 111, 112, 113];

    /**
     * Códigos de retorno de fallas internas de SUNAT, ajenas al comprobante.
     */
    private const SERVICE_CODES = [
        100, 109, 110, 125, 130, 131, 132, 133, 134, 135, 136, 137, 138,
        200, 251, 253, 254, 303, 304, 307,
        500, // API de guías: HTTP 500
    ];

    /**
     * 0011: el comprobante no existe (consulta de CDR), 0127: el ticket no existe.
     */
    private const NOT_FOUND_CODES = [11, 127];

    public readonly ErrorType $type;

    /**
     * Si tiene sentido repetir la operación más tarde: enviar el mismo XML, o consultar el mismo ticket.
     */
    public readonly bool $retryable;

    /**
     * @param string   $code       Código de retorno de SUNAT, o el de {@see CustomErrorCodes} si SUNAT no informó uno
     * @param int|null $httpStatus Código HTTP, si el API de guías no informó un código de SUNAT
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly ?int $httpStatus = null
    ) {
        $this->type = self::typeOf($code, $httpStatus);
        $this->retryable = $this->type === ErrorType::Connection || $this->type === ErrorType::Service;
    }

    private static function typeOf(string $code, ?int $httpStatus): ErrorType
    {
        if ($code === CustomErrorCodes::CONNECTION_CODE) {
            return ErrorType::Connection;
        }

        return match (true) {
            self::isHttpRequestError($httpStatus) => ErrorType::Request,
            !ctype_digit($code), in_array((int)$code, self::SERVICE_CODES, true) => ErrorType::Service,
            in_array((int)$code, self::CREDENTIALS_CODES, true) => ErrorType::Credentials,
            in_array((int)$code, self::NOT_FOUND_CODES, true) => ErrorType::NotFound,
            default => ErrorType::Request,
        };
    }

    /**
     * HTTP 4xx, excepto 408 (tiempo agotado) y 429 (demasiadas peticiones): se pueden reintentar.
     */
    private static function isHttpRequestError(?int $httpStatus): bool
    {
        return $httpStatus >= 400 && $httpStatus < 500 && !in_array($httpStatus, [408, 429], true);
    }
}
