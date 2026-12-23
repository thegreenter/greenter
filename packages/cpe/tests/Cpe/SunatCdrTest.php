<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Result;
use Greenter\Cpe\Status;
use Greenter\Cpe\Sunat;
use Greenter\Model\Sale\Invoice;
use PHPUnit\Framework\TestCase;
use SoapFault;

class SunatCdrTest extends TestCase
{
    use CpeTestTrait;

    private const NAME = '20123456789-01-F001-123';

    public function testAcceptsDocumentSignedDocumentAndName(): void
    {
        $calls = [];
        $sunat = $this->sunat(function (string $url, string $operation, array $params) use (&$calls) {
            $calls[] = [$url, $operation, $params];

            return self::status('0004', 'La constancia existe', self::cdrZip('0', 'Aceptada', ['4252 - Nota']));
        });
        $invoice = $this->document('InvoiceStore');

        foreach ([$invoice, $sunat->sign($invoice), self::NAME] as $document) {
            $result = $sunat->cdr($document);

            $this->assertSame(Status::Accepted, $result->status);
            $this->assertSame(['4252 - Nota'], $result->observations);
            $this->assertNotEmpty($result->cdrZip);
            $this->assertNull($result->xml);
            $this->assertNull($result->error);
        }

        $expected = ['url-cdr', 'getStatusCdr', [
            'rucComprobante' => '20123456789',
            'tipoComprobante' => '01',
            'serieComprobante' => 'F001',
            'numeroComprobante' => 123,
        ]];
        $this->assertSame([$expected, $expected, $expected], $calls);
    }

    public function testRejectedCdr(): void
    {
        $result = $this->cdr(self::status('0004', 'La constancia existe', self::cdrZip('2335', 'Alterado')));

        $this->assertSame(Status::Rejected, $result->status);
        $this->assertSame('2335', $result->error->code);
        $this->assertSame('Alterado', $result->error->message);
    }

    /**
     * @dataProvider withoutCdrProvider
     */
    public function testWithoutCdr(string $code, Status $status, ?ErrorType $type, bool $retryable = false): void
    {
        $result = $this->cdr(self::status($code, 'Mensaje de SUNAT'));

        $this->assertSame($status, $result->status);
        $this->assertSame($type, $result->error?->type);
        if ($type !== null) {
            $this->assertSame('Mensaje de SUNAT', $result->error->message);
            $this->assertSame($retryable, $result->error->retryable);
        }
    }

    public function withoutCdrProvider(): array
    {
        return [
            'aceptado' => ['0001', Status::Accepted, null],
            'rechazado' => ['0002', Status::Rejected, ErrorType::Request],
            'RUC inválido' => ['0004', Status::Failed, ErrorType::Request],
            'serie no soportada' => ['0010', Status::Failed, ErrorType::Request],
            'no existe' => ['0011', Status::Failed, ErrorType::NotFound],
            'falla de SUNAT' => ['0109', Status::Failed, ErrorType::Service, true],
            'ticket' => ['0127', Status::Failed, ErrorType::NotFound],
            'sin CDR' => ['0', Status::Failed, ErrorType::Service, true],
            'en proceso' => ['98', Status::Failed, ErrorType::Service, true],
        ];
    }

    /**
     * El envío se aceptó: la baja posterior solo se avisa.
     */
    public function testVoided(): void
    {
        $result = $this->cdr(self::status('0003', 'El comprobante existe pero está de baja.'));

        $this->assertSame(Status::Accepted, $result->status);
        $this->assertNull($result->error);
        $this->assertSame(['El comprobante existe pero está de baja.'], $result->observations);
    }

    public function testErrors(): void
    {
        $responses = [
            [fn () => throw new SoapFault('HTTP', 'Unauthorized'), ErrorType::Credentials],
            [fn () => throw new SoapFault('HTTP', 'Could not connect to host'), ErrorType::Connection],
            [fn () => (object)[], ErrorType::Service],
            [fn () => self::status('0004', '', 'no es un zip'), ErrorType::Service],
        ];
        foreach ($responses as [$response, $type]) {
            $result = $this->sunat($response)->cdr(self::NAME);

            $this->assertSame(Status::Failed, $result->status);
            $this->assertSame($type, $result->error->type);
            $this->assertNotEmpty($result->error->message);
        }
    }

    public function testNotAvailableInBeta(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('producción');

        Sunat::beta(Certificate::fromPem(self::pem()), new ClaveSol('20123456789', 'MODDATOS', 'moddatos'))->cdr(self::NAME);
    }

    public function testSummaryHasNoCdrQuery(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('ticket');

        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->cdr($this->document('VoidedStore'));
    }

    public function testIncompleteDocument(): void
    {
        $this->expectException(CpeException::class);
        $this->expectExceptionMessage('Faltan datos');

        $this->sunat(fn () => $this->fail('No debe llamar a SUNAT'))->cdr(new Invoice());
    }

    /**
     * El servicio solo existe en producción: se comprueba la conexión con un usuario inexistente.
     *
     * @group integration
     */
    public function testRealServiceRejectsCredentials(): void
    {
        $sunat = Sunat::production(Certificate::fromPem(self::pem()), new ClaveSol('20000000001', 'MODATOS', 'modatos'));

        $result = $sunat->cdr('20000000001-01-F001-1');

        $this->assertSame(Status::Failed, $result->status);
        $this->assertSame(ErrorType::Credentials, $result->error->type, $result->error->code.' '.$result->error->message);
    }

    private function cdr(object $response): Result
    {
        return $this->sunat(fn () => $response)->cdr(self::NAME);
    }

    private static function status(string $code, string $message, ?string $content = null): object
    {
        $status = ['statusCode' => $code, 'statusMessage' => $message];

        return (object)['statusCdr' => (object)($content === null ? $status : $status + ['content' => $content])];
    }
}
