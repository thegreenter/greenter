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
        $response = $this->nextFinal('send()');
        $this->sent[] = $document;

        if ($response->isAccepted() && DocumentRoute::for($document->type)->usesTicket) {
            return (new SummaryResult())->setTicket((string)count($this->sent))->setSuccess(true);
        }

        return $response->fill(new BillResult(), $document->name);
    }

    public function status(Ticket $ticket): StatusResult
    {
        return $this->next()->fill(new StatusResult(), $ticket->number);
    }

    public function cdr(DocumentId $id): StatusCdrResult
    {
        return $this->nextFinal('cdr()')->fill(new StatusCdrResult(), "$id->series-$id->number");
    }

    private function nextFinal(string $operation): FakeResponse
    {
        $response = $this->next();
        if ($response->code === FakeResponse::PENDING) {
            throw new CpeException("FakeSunat::pending() solo aplica a status(), pero la siguiente operación fue $operation.");
        }

        return $response;
    }

    private function next(): FakeResponse
    {
        return array_shift($this->responses) ?? new FakeResponse('0', 'Aceptado');
    }
}
