<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Origen de un error.
 */
enum ErrorType: string
{
    /** Sin respuesta de SUNAT. El comprobante pudo haberse recibido. */
    case Connection = 'connection';

    /** Clave SOL incorrecta o usuario sin permisos. */
    case Credentials = 'credentials';

    /** El comprobante o la consulta tienen un error por corregir. */
    case Request = 'request';

    /** SUNAT no tiene registrado el comprobante o el ticket consultado. */
    case NotFound = 'not_found';

    /** Falla temporal del servicio de SUNAT, o respuesta incompleta: un envío pudo haberse recibido. */
    case Service = 'service';

    /**
     * Si tiene sentido repetir la operación más tarde: enviar el mismo XML, o consultar el mismo ticket.
     */
    public function isRetryable(): bool
    {
        return $this === self::Connection || $this === self::Service;
    }
}
