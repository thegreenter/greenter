<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Model\Summary\Summary;
use PHPUnit\Framework\TestCase;

/**
 * @group integration
 */
class SunatBetaTest extends TestCase
{
    use CpeTestTrait;

    /**
     * @dataProvider billProvider
     */
    public function testSendBill(string $store): void
    {
        $result = $this->beta()->send($this->document($store));

        $this->assertSame(Status::Accepted, $result->status, $result->error?->code.' '.$result->error?->message);
        $this->assertNotEmpty($result->cdrZip);
    }

    public function billProvider(): array
    {
        return [['InvoicePagoCreditoStore'], ['BoletaStore'], ['RetentionStore']];
    }

    /**
     * SUNAT informa el rechazo como un error SOAP, sin CDR: al segundo documento le falta el cobro (2697).
     */
    public function testRejected(): void
    {
        $result = $this->beta()->send($this->document('PerceptionStore'));

        $this->assertSame(Status::Rejected, $result->status);
        $this->assertSame('2697', $result->error->code);
        $this->assertNull($result->cdr);
    }

    /**
     * @dataProvider summaryProvider
     */
    public function testSendSummaryAndStatus(string $store): void
    {
        $sunat = $this->beta();
        $document = $this->document($store);
        if ($document instanceof Summary) {
            // SUNAT beta aún no reconoce los códigos 06 a 09 del catálogo 11.
            foreach ($document->getItems() as $item) {
                $item->setGratuitas(null);
            }
        }
        $sent = $sunat->send($document);
        $this->assertSame(Status::Pending, $sent->status, $sent->error?->code.' '.$sent->error?->message);

        $result = $sunat->status((string)$sent->ticket);
        $this->assertContains($result->status, [Status::Accepted, Status::Pending], $result->error?->code.' '.$result->error?->message);
    }

    public function summaryProvider(): array
    {
        return [['SummaryStore'], ['VoidedStore'], ['ReversionStore']];
    }

    private function beta(): Sunat
    {
        return Sunat::beta(
            Certificate::fromPem(self::pem()),
            new ClaveSol('20123456789', 'MODDATOS', 'moddatos')
        );
    }
}
