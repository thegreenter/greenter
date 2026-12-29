<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Status;
use Greenter\Cpe\Testing\FakeCertificate;
use Greenter\Cpe\Testing\FakeSunat;
use PHPUnit\Framework\TestCase;

class FakeSunatTest extends TestCase
{
    use CpeTestTrait;

    public function testAcceptByDefault(): void
    {
        $fake = new FakeSunat();

        $result = $fake->sunat->send($this->document('InvoicePagoCreditoStore'));

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertSame('0', $result->cdr->getCode());
        $this->assertSame('20123456789-01-F001-123', $result->cdr->getId());
        $this->assertStringStartsWith('PK', $result->cdrZip);
        $this->assertCount(1, $fake->sent());
        $this->assertSame('20123456789-01-F001-123', $fake->sent()[0]->name);
        $this->assertSame($result->xml, $fake->sent()[0]->xml);
    }

    public function testResponsesInOrder(): void
    {
        $fake = (new FakeSunat())
            ->accept('4252 - A & B', '4260 - <C>')
            ->reject('2335', 'Alterado & <roto>')
            ->fail(ErrorType::Connection, 'Sin conexión');
        $invoice = $this->document('InvoicePagoCreditoStore');

        $accepted = $fake->sunat->send($invoice);
        $rejected = $fake->sunat->send($invoice);
        $failed = $fake->sunat->send($invoice);

        $this->assertSame(['4252 - A & B', '4260 - <C>'], $accepted->observations);
        $this->assertSame(Status::Rejected, $rejected->status);
        $this->assertSame('2335', $rejected->error->code);
        $this->assertSame('Alterado & <roto>', $rejected->error->message);
        $this->assertNotNull($rejected->cdr);
        $this->assertSame(Status::Failed, $failed->status);
        $this->assertSame('Sin conexión', $failed->error->message);
        $this->assertTrue($failed->error->retryable);
        $this->assertCount(3, $fake->sent());
        $this->assertSame(Status::Accepted, $fake->sunat->send($invoice)->status);
        $this->assertTrue($accepted->isAccepted() && $accepted->error === null);
        $this->assertTrue($rejected->isRejected() && !$rejected->isFailed());
        $this->assertTrue($failed->isFailed() && !$failed->isPending());
    }

    public function testFailTypes(): void
    {
        $fake = new FakeSunat();
        foreach (ErrorType::cases() as $type) {
            $result = $fake->fail($type)->sunat->cdr('20123456789-01-F001-1');

            $this->assertSame(Status::Failed, $result->status);
            $this->assertSame($type, $result->error->type);
        }
    }

    /**
     * @dataProvider ticketProvider
     */
    public function testTicket(string $store, string $ticket): void
    {
        $fake = (new FakeSunat())->accept()->pending()->reject('2220');

        $sent = $fake->sunat->send($this->document($store));

        $this->assertSame(Status::Pending, $sent->status);
        $this->assertSame($ticket, (string)$sent->ticket);
        $this->assertSame(Status::Pending, $fake->sunat->status($sent->ticket)->status);
        $this->assertSame(Status::Rejected, $fake->sunat->status($sent->ticket)->status);
    }

    public function ticketProvider(): array
    {
        return [['VoidedStore', 'fe:1'], ['DespatchStore', 'gre:1']];
    }

    public function testCdr(): void
    {
        $result = (new FakeSunat())->sunat->cdr('20123456789-01-F001-1');

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertSame('F001-1', $result->cdr->getId());
    }

    public function testRejectWithoutCdr(): void
    {
        $fake = (new FakeSunat())->reject('2335', 'Alterado', cdr: false);

        $result = $fake->sunat->send($this->document('InvoicePagoCreditoStore'));

        $this->assertSame(Status::Rejected, $result->status);
        $this->assertSame('2335', $result->error->code);
        $this->assertSame('Alterado', $result->error->message);
        $this->assertNull($result->cdr);
        $this->assertNull($result->cdrZip);
    }

    public function testAcceptWithoutCdr(): void
    {
        $result = (new FakeSunat())->acceptWithoutCdr()->sunat->cdr('20123456789-01-F001-1');

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertNull($result->cdr);
        $this->assertNull($result->error);
    }

    public function testAcceptWithoutCdrOnlyForCdr(): void
    {
        $fake = (new FakeSunat())->acceptWithoutCdr();

        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('solo aplica a cdr(), pero la operación fue status()');
        $fake->sunat->status('fe:1');
    }

    public function testPendingOnlyForStatus(): void
    {
        $fake = (new FakeSunat())->pending();

        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('send()');
        $fake->sunat->send($this->document('InvoicePagoCreditoStore'));
    }

    public function testInvalidRejectCode(): void
    {
        $this->expectException(CpeException::class);
        (new FakeSunat())->reject('0109');
    }

    public function testCertificateWithoutOpensslConfig(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('openssl.cnf');
        FakeCertificate::create(['config' => __DIR__.'/no-existe.cnf']);
    }
}
