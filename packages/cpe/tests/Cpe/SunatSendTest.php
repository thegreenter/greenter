<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Closure;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Status;
use Greenter\Cpe\XmlGenerator;
use Greenter\Model\Sale\Invoice;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Zip\ZipFly;
use Greenter\XmlUtils\InvalidXmlException;
use PHPUnit\Framework\TestCase;
use SoapFault;

class SunatSendTest extends TestCase
{
    use CpeTestTrait;

    /**
     * @dataProvider billProvider
     */
    public function testSendBill(string $store, string $endpoint): void
    {
        $document = $this->document($store);
        $sent = [];
        $sunat = $this->sunat(function (string $url, string $operation, array $params) use (&$sent) {
            $sent = [$url, $operation, $params];

            return (object)['applicationResponse' => self::cdrZip('0')];
        });

        $result = $sunat->send($document);

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertNull($result->error);
        $this->assertNull($result->ticket);
        $this->assertSame('0', $result->cdr->getCode());
        $this->assertSame(self::cdrZip('0'), $result->cdrZip);
        $this->assertSame([$endpoint, 'sendBill'], [$sent[0], $sent[1]]);
        $this->assertSame($document->getName().'.zip', $sent[2]['fileName']);

        $files = (new ZipFly())->decompress($sent[2]['contentFile']);
        $this->assertSame($document->getName().'.xml', $files[0]['filename']);
        $this->assertSame($result->xml, $files[0]['content']);
    }

    public function billProvider(): array
    {
        return [
            'factura' => ['InvoiceStore', 'url-fe'],
            'boleta' => ['BoletaStore', 'url-fe'],
            'nota' => ['NoteStore', 'url-fe'],
            'retención' => ['RetentionStore', 'url-otros'],
            'percepción' => ['PerceptionStore', 'url-otros'],
        ];
    }

    /**
     * @dataProvider summaryProvider
     */
    public function testSendSummary(string $store, string $endpoint, string $ticket): void
    {
        $document = $this->document($store);
        $sent = [];
        $sunat = $this->sunat(function (string $url, string $operation, array $params) use (&$sent) {
            $sent = [$url, $operation, $params['fileName']];

            return (object)['ticket' => '1700000000001'];
        });

        $result = $sunat->send($document);

        $this->assertSame(Status::Pending, $result->status);
        $this->assertSame($ticket, (string)$result->ticket);
        $this->assertNotEmpty($result->xml);
        $this->assertNull($result->error);
        $this->assertSame([$endpoint, 'sendSummary', $document->getName().'.zip'], $sent);
    }

    public function summaryProvider(): array
    {
        return [
            'resumen' => ['SummaryStore', 'url-fe', 'fe:1700000000001'],
            'baja' => ['VoidedStore', 'url-fe', 'fe:1700000000001'],
            'reversión' => ['ReversionStore', 'url-otros', 'otros:1700000000001'],
        ];
    }

    /**
     * El estado depende del código, no de si llega en el CDR o como error SOAP.
     *
     * @dataProvider codeProvider
     */
    public function testStatusByCode(string $code, Status $status, ?ErrorType $type): void
    {
        $responses = [
            'cdr' => fn () => (object)['applicationResponse' => self::cdrZip($code, 'Motivo')],
            'fault' => fn () => throw new SoapFault('soap-env:Client.'.$code, 'Motivo'),
        ];
        if ($status === Status::Accepted) {
            unset($responses['fault']);
        }

        foreach ($responses as $channel => $response) {
            $result = $this->sunat($response)->send($this->document('InvoiceStore'));

            $this->assertSame($status, $result->status, $channel);
            $this->assertSame($type, $result->error?->type, $channel);
            $this->assertNotEmpty($result->xml, $channel);
            $this->assertSame($channel === 'cdr', $result->cdr !== null, $channel);
            if ($status !== Status::Accepted) {
                $this->assertSame($code, $result->error->code, $channel);
                $this->assertSame('Motivo', $result->error->message, $channel);
            }
        }
    }

    public function codeProvider(): array
    {
        return [
            ['0', Status::Accepted, null],
            ['4000', Status::Accepted, null],
            ['2000', Status::Rejected, ErrorType::Request],
            ['3999', Status::Rejected, ErrorType::Request],
            ['1033', Status::Failed, ErrorType::Request],
            ['1999', Status::Failed, ErrorType::Request],
            ['0102', Status::Failed, ErrorType::Credentials],
            ['0109', Status::Failed, ErrorType::Service],
        ];
    }

    public function testObservations(): void
    {
        $notes = ['4252 - El dato ingresado como atributo es incorrecto', '4287 - Otra'];
        $result = $this->sunat(fn () => (object)['applicationResponse' => self::cdrZip('0', 'Aceptada', $notes)])
            ->send($this->document('InvoiceStore'));

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertSame($notes, $result->observations);
    }

    /**
     * @dataProvider unreadableProvider
     */
    public function testUnreadableResponseKeepsXml(string $content): void
    {
        $result = $this->sunat(fn () => (object)['applicationResponse' => $content])->send($this->document('InvoiceStore'));

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Service, $result->error->type);
        $this->assertNotEmpty($result->error->message);
        $this->assertNotEmpty($result->xml);
    }

    public function unreadableProvider(): array
    {
        return [
            'sin CDR' => [''],
            'zip dañado' => ['no es un zip'],
            'sin XML' => [(string)(new ZipFly())->compress('leeme.txt', 'x')],
            'CDR sin código' => [self::cdrZip('')],
        ];
    }

    public function testSummaryWithoutTicketIsFailed(): void
    {
        $result = $this->sunat(fn () => (object)['ticket' => ''])->send($this->document('SummaryStore'));

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Service, $result->error->type);
    }

    public function testSignThenSendSameXml(): void
    {
        $sunat = $this->sunat(fn () => (object)['applicationResponse' => self::cdrZip('0')]);
        $signed = $sunat->sign($this->document('InvoiceStore'));

        $this->assertSame($signed->xml, $sunat->send($signed)->xml);
        $this->assertSame($signed->xml, $sunat->send($signed->xml)->xml);
    }

    public function testSubclassOfModel(): void
    {
        $class = new class extends Invoice {
        };
        $invoice = $this->document('InvoiceStore');
        foreach (['TipoDoc', 'Serie', 'Correlativo', 'FechaEmision', 'Emisor', 'Cliente', 'FormaPago', 'Items'] as $field) {
            $class->{'set'.$field}($invoice->{'get'.$field}());
        }

        $result = $this->sunat(fn () => (object)['applicationResponse' => self::cdrZip('0')])->send($class);

        $this->assertSame(Status::Accepted, $result->status);
    }

    public function testDespatchIsSignedButNotSent(): void
    {
        $sunat = $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'));
        $signed = $sunat->sign($this->document('DespatchStore'));
        $this->assertSame($this->document('DespatchStore')->getName(), $signed->name);

        $this->expectException(DocumentNoSupportException::class);
        $sunat->send($signed);
    }

    /**
     * Algunos servicios solo informan el código, sin mensaje.
     *
     * @dataProvider onlyCodeProvider
     */
    public function testOnlyCodeUsesCatalogMessage(Closure $response, string $code, string $message): void
    {
        $result = $this->sunat($response)->send($this->document('InvoiceStore'));

        $this->assertSame($code, $result->error->code);
        $this->assertSame($message, $result->error->message);
    }

    public function onlyCodeProvider(): array
    {
        $fault = static fn (string $code) => static fn () => throw new SoapFault('Client', $code);

        return [
            'fault' => [$fault('2108'), '2108', 'Presentacion fuera de fecha'],
            'CDR' => [
                fn () => (object)['applicationResponse' => self::cdrZip('2108', '')], '2108', 'Presentacion fuera de fecha',
            ],
            'fuera del catálogo' => [$fault('3999'), '3999', 'SUNAT respondió con el código 3999, sin descripción.'],
        ];
    }

    public function testUnsignedXml(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('no está firmado');

        $xml = (new XmlGenerator())->build($this->document('InvoiceStore'));
        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->send($xml);
    }

    public function testUnsupportedXml(): void
    {
        $this->expectException(DocumentNoSupportException::class);
        $this->expectExceptionMessage('Order');

        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->send('<Order/>');
    }

    public function testInvalidXml(): void
    {
        $this->expectException(InvalidXmlException::class);

        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->send('no es xml');
    }
}
