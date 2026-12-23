<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\Response\CdrResponse;

/**
 * Resultado de enviar o consultar un comprobante.
 */
final class Result
{
    /**
     * @param string|null      $xml          XML enviado, null al consultar un ticket
     * @param CdrResponse|null $cdr          Constancia de recepción. Un rechazo puede no tenerla
     * @param string|null      $cdrZip       Zip original del CDR, para guardar
     * @param Ticket|null      $ticket       Ticket emitido o consultado
     * @param Error|null       $error        Motivo, si el estado es `Rejected` o `Failed`
     * @param string[]         $observations Observaciones del CDR
     *
     * @internal Lo crea {@see Sunat}
     */
    public function __construct(
        public readonly Status $status,
        public readonly ?string $xml = null,
        public readonly ?CdrResponse $cdr = null,
        public readonly ?string $cdrZip = null,
        public readonly ?Ticket $ticket = null,
        public readonly ?Error $error = null,
        public readonly array $observations = []
    ) {
    }
}
