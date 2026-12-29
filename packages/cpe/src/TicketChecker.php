<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Ws\Builder\DocumentNoSupportException;

/**
 * Consulta un envío pendiente. La implementa {@see Sunat}.
 */
interface TicketChecker
{
    /**
     * @param Ticket|string $ticket {@see Result::$ticket}, o su texto (ejm: `fe:1700000000001`)
     *
     * @throws CpeException               Si el texto del ticket no es válido
     * @throws DocumentNoSupportException Si el servicio del ticket no está soportado
     */
    public function status(Ticket|string $ticket): Result;
}
