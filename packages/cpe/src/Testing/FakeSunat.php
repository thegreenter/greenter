<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\CpeException;
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\SignedDocument;
use Greenter\Cpe\Signer;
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
     */
    public function __construct(?Signer $signer = null)
    {
        $this->gateway = new FakeGateway();
        $this->sunat = new Sunat(
            $signer ?? self::$certificate ??= self::createCertificate(),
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
        $this->gateway->push(new FakeResponse('0', 'Aceptado', array_values($observations)));

        return $this;
    }

    /**
     * Rechazado, con CDR.
     *
     * @param string $code Código de SUNAT, de 2000 a 3999
     *
     * @throws CpeException Si el código no es de un rechazo
     */
    public function reject(string $code = '2335', string $message = 'Rechazo simulado'): self
    {
        if (preg_match('/^[23]\d{3}$/D', $code) !== 1) {
            throw new CpeException("El código '$code' no es de un rechazo, debe estar entre 2000 y 3999.");
        }
        $this->gateway->push(new FakeResponse($code, $message));

        return $this;
    }

    /**
     * El ticket sigue en proceso. Solo aplica a `status()`.
     */
    public function pending(): self
    {
        $this->gateway->push(new FakeResponse(FakeResponse::PENDING));

        return $this;
    }

    /**
     * No procesado, ejm: `ErrorType::Connection` si no hay respuesta de SUNAT.
     */
    public function fail(ErrorType $type = ErrorType::Connection, string $message = 'Error simulado'): self
    {
        $this->gateway->push(new FakeResponse(error: $type, message: $message));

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

    private static function createCertificate(): Certificate
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $request = $key !== false ? openssl_csr_new(['commonName' => 'FakeSunat'], $key) : false;
        $certificate = $request instanceof \OpenSSLCertificateSigningRequest
            ? openssl_csr_sign($request, null, $key, 1)
            : false;
        if ($certificate === false || !openssl_x509_export($certificate, $pem) || !openssl_pkey_export($key, $privateKey)) {
            throw new CpeException(
                'OpenSSL no pudo crear el certificado de prueba (revisar openssl.cnf). Indicar uno en new FakeSunat($certificate).'
            );
        }

        return Certificate::fromPem($privateKey.$pem);
    }
}
