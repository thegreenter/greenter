<?php

declare(strict_types=1);

namespace Greenter\Ws\Services;

/**
 * Class CustomErrorCodes.
 *
 * @internal
 */
final class CustomErrorCodes
{
    public const CDR_NOTFOUND_CODE = 'CDR';
    public const CDR_NOTFOUND_BILL_MSG = 'CDR no encontrado. La respuesta del servicio de SUNAT no incluyó el CDR.';
    public const TICKET_NOTFOUND_MSG = 'Ticket no encontrado. La respuesta del servicio de SUNAT no incluyó el ticket.';
    public const CDR_NOTFOUND_EXT_MSG = 'CDR no encontrado en código estado: 98 (Procesado).';

    /**
     * SUNAT rechaza las credenciales inválidas con un HTTP 401 sin sobre SOAP, sin indicar
     * si falló el usuario o la clave; se reporta como 0102 (catálogo de errores de SUNAT).
     */
    public const UNAUTHORIZED_CODE = '0102';
    public const UNAUTHORIZED_MSG = 'Usuario o contraseña incorrectos (HTTP 401 Unauthorized).';

    /**
     * Sin respuesta del servicio (DNS, conexión, tiempo de espera). Es el `faultcode` que asigna \SoapClient a los
     * errores de transporte; el API REST (GRE) usa el mismo.
     */
    public const CONNECTION_CODE = 'HTTP';

    /**
     * API REST (GRE): credenciales rechazadas al obtener el token (HTTP 400 o 401) o al usarlo (HTTP 401).
     */
    public const UNAUTHORIZED_API_MSG = 'No autorizado: verificar las credenciales del API (client_id, client_secret) y la Clave SOL.';
}