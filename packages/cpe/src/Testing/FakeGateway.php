<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Cpe\CpeException;
use Greenter\Cpe\DocumentId;
use Greenter\Cpe\DocumentRoute;
use Greenter\Cpe\Gateway;
use Greenter\Cpe\SignedDocument;
use Greenter\Cpe\Ticket;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Model\Response\SummaryResult;

/**
 * @internal
 */
final class FakeGateway implements Gateway
{
    /**
     * @var list<FakeResponse>
     */
    private array $responses = [];

    /**
     * @var list<SignedDocument>
     */
    private array $sent = [];

    public function push(FakeResponse $response): void
    {
        $this->responses[] = $response;
    }

    /**
     * @return list<SignedDocument>
     */
    public function getSent(): array
    {
        return $this->sent;
    }

    public function send(SignedDocument $document): BaseResult
    {
        $response = $this->next('send');
        $this->sent[] = $document;

        if ($response->isAccepted() && DocumentRoute::for($document->type)->usesTicket) {
            return (new SummaryResult())->setTicket((string)count($this->sent))->setSuccess(true);
        }

        return $response->fill(new BillResult(), $document->name);
    }

    public function status(Ticket $ticket): StatusResult
    {
        return $this->next('status')->fill(new StatusResult(), $ticket->number);
    }

    public function cdr(DocumentId $id): StatusCdrResult
    {
        return $this->next('cdr')->fill(new StatusCdrResult(), "$id->series-$id->number");
    }

    /**
     * @param string $operation Operación que se está simulando
     */
    private function next(string $operation): FakeResponse
    {
        $response = array_shift($this->responses) ?? new FakeResponse('0', 'Aceptado');
        if ($response->operation !== null && $response->operation !== $operation) {
            throw new CpeException(
                "La respuesta definida en FakeSunat solo aplica a $response->operation(), pero la operación fue $operation()."
            );
        }

        return $response;
    }
}
