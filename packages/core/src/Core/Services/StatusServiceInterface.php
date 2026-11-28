<?php

declare(strict_types=1);

namespace Greenter\Services;

use Greenter\Model\Response\StatusResult;

/**
 * Consulta el estado de un envío asíncrono por su ticket (SOAP: resumen diario y comunicación de
 * baja; API REST: guía de remisión).
 *
 * Los errores del servicio se informan en el resultado (`StatusResult::getError()`).
 */
interface StatusServiceInterface
{
    public function getStatus(?string $ticket): StatusResult;
}
