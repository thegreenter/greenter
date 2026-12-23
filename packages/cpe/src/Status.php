<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Estado de un comprobante enviado a SUNAT.
 */
enum Status: string
{
    /** Aceptado, puede tener observaciones ({@see Result::$observations}). */
    case Accepted = 'accepted';

    /** Rechazado por SUNAT (códigos 2000 a 3999), el motivo está en {@see Result::$error}. */
    case Rejected = 'rejected';

    /** SUNAT lo está procesando, consultar {@see Result::$ticket} con {@see Sunat::status()}. */
    case Pending = 'pending';

    /** SUNAT no lo procesó o no se obtuvo su respuesta, el motivo está en {@see Result::$error}. */
    case Failed = 'failed';
}
