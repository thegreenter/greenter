<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\SignedDocument;
use Greenter\Cpe\Signer;
use Greenter\Cpe\SunatCodes;
use Greenter\Cpe\Sunat;
use Greenter\Cpe\TicketWaiter;

/**
 * SUNAT simulado, para probar aplicaciones sin conexión ni certificado.
 *
 * `$fake->sunat` genera y firma el XML de verdad, solo la respuesta es simulada: por defecto todo es aceptado.
 * No valida los comprobantes como SUNAT.
 *
 * Cada llamada a `accept()`, `reject()`, `pending()` o `fail()` define la respuesta de una operación (`send()`,
 * `status()` o `cdr()`), en el mismo orden.
 */
final class FakeSunat
{
    /**
     * El que recibe la aplicación.
     */
    public readonly Sunat $sunat;

    private static ?Certificate $certificate = null;

    private readonly FakeGateway $gateway;

    private int $waited = 0;

    /**
     * @param Signer|null $signer Por defecto un certificado autofirmado, creado en memoria
     *
     * @throws CpeException Si OpenSSL no puede crear el certificado
     */
    public function __construct(?Signer $signer = null)
    {
        $this->gateway = new FakeGateway();
        $this->sunat = new Sunat(
            $signer ?? self::$certificate ??= FakeCertificate::create(),
            $this->gateway
        );
    }

    /**
     * Para probar la espera de un ticket: no se detiene, solo suma los segundos en `waited()`.
     *
     * @throws CpeException Si los tiempos no son válidos
     */
    public function waiter(int $timeout = 60, int $interval = 3): TicketWaiter
    {
        return new TicketWaiter($this->sunat, $timeout, $interval, function (int $seconds): void {
            $this->waited += $seconds;
        });
    }

    /**
     * Aceptado. Si el documento se envía con ticket (resumen, baja, guía), `send()` devuelve el ticket.
     */
    public function accept(string ...$observations): self
    {
        $this->gateway->push(FakeResponse::cdr('0', 'Aceptado', array_values($observations)));

        return $this;
    }

    /**
     * Aceptado, pero la consulta no incluye el CDR. Solo aplica a `cdr()`.
     */
    public function acceptWithoutCdr(): self
    {
        $this->gateway->push(FakeResponse::statusCode((string)SunatCodes::CDR_ACCEPTED, 'cdr'));

        return $this;
    }

    /**
     * Rechazado.
     *
     * @param string $code Código de SUNAT, de 2000 a 3999
     * @param bool   $cdr  false si SUNAT responde con un error SOAP: `$result->cdr` y `$result->cdrZip` son null
     *
     * @throws CpeException Si el código no es de un rechazo
     */
    public function reject(string $code = '2335', string $message = 'Rechazo simulado', bool $cdr = true): self
    {
        if (!SunatCodes::isRejection($code)) {
            throw new CpeException("El código '$code' no es de un rechazo, debe estar entre 2000 y 3999.");
        }
        $this->gateway->push($cdr ? FakeResponse::cdr($code, $message) : FakeResponse::error($code, $message));

        return $this;
    }

    /**
     * El ticket sigue en proceso. Solo aplica a `status()`.
     */
    public function pending(): self
    {
        $this->gateway->push(FakeResponse::statusCode((string)SunatCodes::PENDING, 'status'));

        return $this;
    }

    /**
     * No procesado, ejm: `ErrorType::Connection` si no hay respuesta de SUNAT.
     */
    public function fail(ErrorType $type = ErrorType::Connection, string $message = 'Error simulado'): self
    {
        $this->gateway->push(FakeResponse::error(SunatCodes::exampleOf($type), $message));

        return $this;
    }

    /**
     * Comprobantes enviados, incluso si la respuesta fue un rechazo o un error.
     *
     * @return list<SignedDocument>
     */
    public function sent(): array
    {
        return $this->gateway->getSent();
    }

    /**
     * Segundos que habrían esperado los `waiter()`.
     */
    public function waited(): int
    {
        return $this->waited;
    }
}
