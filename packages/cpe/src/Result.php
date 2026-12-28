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
     * @param string|null      $xml          XML enviado, null en las consultas
     * @param CdrResponse|null $cdr          Constancia de recepción. SUNAT puede no incluirla
     * @param string|null      $cdrZip       Zip original del CDR, para guardar
     * @param Ticket|null      $ticket       Ticket emitido o consultado, siempre si el estado es `Pending`
     * @param Error|null       $error        Motivo, solo si el estado es `Rejected` o `Failed`
     * @param string[]         $observations Observaciones del CDR, o aviso de baja al consultarlo
     */
    private function __construct(
        public readonly Status $status,
        public readonly ?string $xml,
        public readonly ?CdrResponse $cdr,
        public readonly ?string $cdrZip,
        public readonly ?Ticket $ticket,
        public readonly ?Error $error,
        public readonly array $observations
    ) {
    }

    /**
     * @internal Lo crea {@see Sunat}
     *
     * @param string[] $observations
     */
    public static function accepted(
        ?string $xml = null,
        ?CdrResponse $cdr = null,
        ?string $cdrZip = null,
        ?Ticket $ticket = null,
        array $observations = []
    ): self {
        return new self(Status::Accepted, $xml, $cdr, $cdrZip, $ticket, null, $observations);
    }

    /**
     * @internal Lo crea {@see Sunat}
     */
    public static function pending(Ticket $ticket, ?string $xml = null): self
    {
        return new self(Status::Pending, $xml, null, null, $ticket, null, []);
    }

    /**
     * @internal Lo crea {@see Sunat}
     *
     * @param string[] $observations
     */
    public static function rejected(
        Error $error,
        ?string $xml = null,
        ?CdrResponse $cdr = null,
        ?string $cdrZip = null,
        ?Ticket $ticket = null,
        array $observations = []
    ): self {
        return new self(Status::Rejected, $xml, $cdr, $cdrZip, $ticket, $error, $observations);
    }

    /**
     * @internal Lo crea {@see Sunat}
     *
     * @param string[] $observations
     */
    public static function failed(
        Error $error,
        ?string $xml = null,
        ?CdrResponse $cdr = null,
        ?string $cdrZip = null,
        ?Ticket $ticket = null,
        array $observations = []
    ): self {
        return new self(Status::Failed, $xml, $cdr, $cdrZip, $ticket, $error, $observations);
    }

    public function isAccepted(): bool
    {
        return $this->status === Status::Accepted;
    }

    public function isRejected(): bool
    {
        return $this->status === Status::Rejected;
    }

    public function isPending(): bool
    {
        return $this->status === Status::Pending;
    }

    public function isFailed(): bool
    {
        return $this->status === Status::Failed;
    }
}
