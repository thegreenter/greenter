<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Status;
use Greenter\Cpe\Ticket;
use Greenter\Ws\Builder\DocumentNoSupportException;
use PHPUnit\Framework\TestCase;
use SoapFault;

class SunatStatusTest extends TestCase
{
    use CpeTestTrait;

    /**
     * @dataProvider ticketProvider
     */
    public function testUsesServiceOfTicket(string $ticket, string $endpoint): void
    {
        $sent = [];
        $sunat = $this->sunat(function (string $url, string $operation, array $params) use (&$sent) {
            $sent = [$url, $operation, $params['ticket']];

            return self::status('0', self::cdrZip('0'));
        });

        $result = $sunat->status($ticket);

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertSame([$endpoint, 'getStatus', '170'], $sent);
        $this->assertSame($ticket, (string)$result->ticket);
        $this->assertNull($result->xml);
        $this->assertNotEmpty($result->cdrZip);
        $this->assertEquals($result, $sunat->status(Ticket::parse($ticket)));
    }

    public function ticketProvider(): array
    {
        return [['fe:170', 'url-fe'], ['otros:170', 'url-otros']];
    }

    public function testPending(): void
    {
        $result = $this->sunat(fn () => self::status('98'))->status('fe:170');

        $this->assertSame(Status::Pending, $result->status);
        $this->assertSame('fe:170', (string)$result->ticket);
        $this->assertNull($result->error);
    }

    public function testRejected(): void
    {
        $result = $this->sunat(fn () => self::status('99', self::cdrZip('2335', 'Alterado')))->status('fe:170');

        $this->assertSame(Status::Rejected, $result->status);
        $this->assertSame('2335', $result->error->code);
        $this->assertSame('Alterado', $result->error->message);
    }

    /**
     * El error es el del CDR, no el código 99 del estado.
     */
    public function testFailedWithCdrCode(): void
    {
        $result = $this->sunat(fn () => self::status('99', self::cdrZip('0109')))->status('fe:170');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame('0109', $result->error->code);
        $this->assertTrue($result->error->retryable);
    }

    public function testTicketNotFound(): void
    {
        $result = $this->sunat(fn () => self::status('0127', 'El ticket no existe'))->status('fe:170');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame('0127', $result->error->code);
        $this->assertStringContainsString('0127', $result->error->message);
        $this->assertFalse($result->error->retryable);
    }

    public function testCodeWithoutCdrIsNotAccepted(): void
    {
        foreach (['0', '99'] as $code) {
            $this->assertSame(Status::Failed, $this->sunat(fn () => self::status($code))->status('fe:170')->status);
        }
        $this->assertSame(Status::Rejected, $this->sunat(fn () => self::status('2335'))->status('fe:170')->status);
    }

    public function testInvalidResponse(): void
    {
        $result = $this->sunat(fn () => (object)[])->status('fe:170');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Service, $result->error->type);
    }

    public function testConnectionError(): void
    {
        $result = $this->sunat(fn () => throw new SoapFault('HTTP', 'Error Fetching http headers'))->status('fe:170');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Connection, $result->error->type);
    }

    public function testDespatchTicketNotSupported(): void
    {
        $this->expectException(DocumentNoSupportException::class);

        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->status('gre:abc-1');
    }

    /**
     * @dataProvider invalidTicketProvider
     */
    public function testInvalidTicket(string $ticket): void
    {
        $this->expectException(CpeException::class);

        Ticket::parse($ticket);
    }

    public function invalidTicketProvider(): array
    {
        return [[''], ['1700000000001'], ['fe:'], ['otro:170']];
    }

    private static function status(string $code, ?string $content = null): object
    {
        return (object)['status' => (object)array_filter(['statusCode' => $code, 'content' => $content], 'is_string')];
    }
}
