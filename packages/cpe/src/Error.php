<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Ws\Services\CustomErrorCodes;

/**
 * Motivo por el que un comprobante no fue aceptado.
 */
final class Error
{
    /**
     * Si tiene sentido repetir la operación más tarde: enviar el mismo XML, o consultar el mismo ticket.
     */
    public readonly bool $retryable;

    /**
     * @param string   $code       Código de retorno de SUNAT, o el de {@see CustomErrorCodes} si SUNAT no informó uno
     * @param int|null $httpStatus Código HTTP, si el API de guías no informó un código de SUNAT
     *
     * @internal Lo crea {@see Sunat}
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly ErrorType $type,
        public readonly ?int $httpStatus = null
    ) {
        $this->retryable = $type->isRetryable();
    }
}
