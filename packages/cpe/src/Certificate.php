<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\XMLSecLibs\Sunat\SignedXml;

/**
 * Certificado digital del emisor.
 */
final class Certificate implements Signer
{
    private SignedXml $signer;

    private function __construct(string $pem)
    {
        $this->signer = new SignedXml();
        $this->signer->setCertificate($pem);
    }

    /**
     * @param string $pem Contenido PEM con la clave privada (sin contraseña) y el certificado
     *
     * @throws CpeException Si falta la clave o el certificado, o no corresponden entre sí
     */
    public static function fromPem(string $pem): self
    {
        $key = openssl_pkey_get_private($pem);
        if ($key === false) {
            throw new CpeException('El PEM no contiene una clave privada válida, o está protegida con contraseña.');
        }

        $certificate = @openssl_x509_read($pem);
        if ($certificate === false) {
            throw new CpeException('El PEM no contiene un certificado válido.');
        }

        if (!openssl_x509_check_private_key($certificate, $key)) {
            throw new CpeException('La clave privada no corresponde al certificado.');
        }

        return new self($pem);
    }

    public function sign(string $xml): string
    {
        return (string)$this->signer->signXml($xml);
    }
}
