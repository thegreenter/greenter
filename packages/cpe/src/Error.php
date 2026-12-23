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
     * @param string $code Código de retorno de SUNAT, o el de {@see CustomErrorCodes} si SUNAT no informó uno
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message
    ) {
        $this->type = self::typeOf($code);
        $this->retryable = $this->type === ErrorType::Connection || $this->type === ErrorType::Service;
    }

    private static function typeOf(string $code): ErrorType
    {
        if ($code === CustomErrorCodes::CONNECTION_CODE) {
            return ErrorType::Connection;
        }

        return match (true) {
            !ctype_digit($code), in_array((int)$code, self::SERVICE_CODES, true) => ErrorType::Service,
            in_array((int)$code, self::CREDENTIALS_CODES, true) => ErrorType::Credentials,
            in_array((int)$code, self::NOT_FOUND_CODES, true) => ErrorType::NotFound,
            default => ErrorType::Request,
        };
    }
}
