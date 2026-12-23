<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Servicio de SUNAT que recibe un comprobante.
 */
enum Service: string
{
    /** Facturas, boletas, notas, resúmenes diarios y comunicaciones de baja. */
    case Factura = 'fe';

    /** Retenciones, percepciones y sus reversiones. */
    case OtrosCpe = 'otros';

    /** Guías de remisión. */
    case Guia = 'gre';
}
