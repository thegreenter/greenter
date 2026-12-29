<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Ws\Services\CustomErrorCodes;

/**
 * Significado de los códigos de retorno de SUNAT. Único lugar que lo define.
 *
 * @internal
 */
final class SunatCodes
{
    /**
     * El ticket sigue en proceso.
     */
    public const PENDING = 98;

    /**
     * Códigos de la consulta de CDR (Manual del programador de SUNAT, anexo 2): 0001 aceptado, 0002 rechazado
     * y 0003 de baja.
     */
    public const CDR_ACCEPTED = 1;
    public const CDR_REJECTED = 2;
    public const CDR_VOIDED = 3;

    private const REJECTION_FROM = 2000;
    private const REJECTION_UNTIL = 4000;

    private const CREDENTIALS = [101, 102, 103, 104, 105, 106, 111, 112, 113];

    /**
     * Fallas internas de SUNAT, ajenas al comprobante.
     */
    private const SERVICE = [
        100, 109, 110, 125, 130, 131, 132, 133, 134, 135, 136, 137, 138,
        200, 251, 253, 254, 303, 304, 307,
        500, // API de guías: HTTP 500
    ];

    /**
     * 0011: el comprobante no existe (consulta de CDR), 0127: el ticket no existe.
     */
    private const NOT_FOUND = [11, 127];

    /**
     * SUNAT rechazó el comprobante: códigos 2000 a 3999.
     */
    public static function isRejection(string $code): bool
    {
        return ctype_digit($code) && (int)$code >= self::REJECTION_FROM && (int)$code < self::REJECTION_UNTIL;
    }

    /**
     * @param string   $code       Código de retorno de SUNAT, o el de {@see CustomErrorCodes} si SUNAT no informó uno
     * @param int|null $httpStatus Código HTTP, si el API de guías no informó un código de SUNAT
     */
    public static function typeOf(string $code, ?int $httpStatus = null): ErrorType
    {
        if ($code === CustomErrorCodes::CONNECTION_CODE) {
            return ErrorType::Connection;
        }

        return match (true) {
            self::isHttpRequestError($httpStatus) => ErrorType::Request,
            !ctype_digit($code), in_array((int)$code, self::SERVICE, true) => ErrorType::Service,
            in_array((int)$code, self::CREDENTIALS, true) => ErrorType::Credentials,
            in_array((int)$code, self::NOT_FOUND, true) => ErrorType::NotFound,
            default => ErrorType::Request,
        };
    }

    /**
     * Un código de cada tipo de error, para simular respuestas: {@see SunatCodes::typeOf()} devuelve el mismo tipo.
     */
    public static function exampleOf(ErrorType $type): string
    {
        return match ($type) {
            ErrorType::Connection => CustomErrorCodes::CONNECTION_CODE,
            ErrorType::Credentials => CustomErrorCodes::UNAUTHORIZED_CODE,
            ErrorType::Service => '0109',
            ErrorType::NotFound => '0127',
            ErrorType::Request => '0306',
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
