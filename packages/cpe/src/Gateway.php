<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Ws\Builder\DocumentNoSupportException;

/**
 * Comunicación con SUNAT. Los errores del servicio y de conexión se informan en el resultado.
 */
interface Gateway
{
    /**
     * @throws DocumentNoSupportException Si no puede enviar el documento
     */
    public function send(SignedDocument $document): BaseResult;

    /**
     * @throws DocumentNoSupportException Si no puede consultar el servicio del ticket
     */
    public function status(Ticket $ticket): StatusResult;

    /**
     * @throws CpeException Si el entorno no tiene consulta de CDR
     */
    public function cdr(DocumentId $id): StatusCdrResult;
}
