<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Result;
use Greenter\Cpe\Status;
use Greenter\Cpe\Testing\FakeSunat;
use Greenter\Cpe\Ticket;
use Greenter\Cpe\TicketChecker;
use Greenter\Cpe\TicketWaiter;
use PHPUnit\Framework\TestCase;

class TicketWaiterTest extends TestCase
{
    use CpeTestTrait;

    public function testWaitUntilProcessed(): void
    {
        $fake = (new FakeSunat())->pending()->fail()->accept();

        $result = $fake->waiter()->wait('fe:1');

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertSame(6, $fake->waited());
    }

    public function testWaitStopsOnFinalError(): void
    {
        $fake = (new FakeSunat())->fail(ErrorType::Credentials);

        $this->assertSame(Status::Failed, $fake->waiter()->wait('fe:1')->status);
        $this->assertSame(0, $fake->waited());
    }

    /**
     * @dataProvider timeoutProvider
     */
    public function testWaitTimeout(int $timeout, int $interval, int $queries): void
    {
        $fake = new FakeSunat();
        for ($i = 0; $i < $queries; $i++) {
            $fake->pending();
        }

        $result = $fake->waiter($timeout, $interval)->wait('fe:1');

        $this->assertSame(Status::Pending, $result->status);
        $this->assertSame('fe:1', (string)$result->ticket);
        $this->assertSame($timeout, $fake->waited());
        // La siguiente respuesta ya es la predeterminada: se hicieron todas las consultas esperadas.
        $this->assertSame(Status::Accepted, $fake->sunat->status('fe:1')->status);
    }

    public function timeoutProvider(): array
    {
        return [[0, 3, 1], [3, 3, 2], [10, 4, 4]];
    }

    /**
     * @dataProvider invalidWaitProvider
     */
    public function testInvalidWait(int $timeout, int $interval): void
    {
        $this->expectException(CpeException::class);
        (new FakeSunat())->waiter($timeout, $interval);
    }

    public function testWaitSleeps(): void
    {
        $codes = ['98', '0'];
        $cdr = self::cdrZip('0');
        $sunat = $this->sunat(static function () use (&$codes, $cdr): object {
            return (object)['status' => (object)['statusCode' => array_shift($codes), 'content' => $cdr]];
        });

        $start = microtime(true);
        $result = (new TicketWaiter($sunat, 5, 1))->wait('fe:1');

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertGreaterThan(0.9, microtime(true) - $start);
    }

    public function invalidWaitProvider(): array
    {
        return [[-1, 3], [60, 0]];
    }

    public function testWaitsOnAnyTicketChecker(): void
    {
        $checker = new class() implements TicketChecker {
            public int $calls = 0;

            public function status(Ticket|string $ticket): Result
            {
                $ticket = is_string($ticket) ? Ticket::parse($ticket) : $ticket;

                return ++$this->calls < 3 ? Result::pending($ticket) : Result::accepted(ticket: $ticket);
            }
        };

        $result = (new TicketWaiter($checker, 60, 3, static function (): void {
        }))->wait('fe:1');

        $this->assertTrue($result->isAccepted());
        $this->assertSame(3, $checker->calls);
    }
}
