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
        try {
            $key = openssl_pkey_get_private($pem);
            if ($key === false) {
                throw new CpeException('El PEM no contiene una clave privada válida, o está protegida con contraseña.');
            }

            // A diferencia de las demás funciones, emite un aviso de PHP si el contenido no es válido.
            $certificate = @openssl_x509_read($pem);
            if ($certificate === false) {
                throw new CpeException('El PEM no contiene un certificado válido.');
            }

            if (!openssl_x509_check_private_key($certificate, $key)) {
                throw new CpeException('La clave privada no corresponde al certificado.');
            }

            return new self($pem);
        } finally {
            // El motivo ya está en la excepción: no dejar errores de OpenSSL para las llamadas siguientes.
            self::clearErrors();
        }
    }

    /**
     * @param string $pfx Contenido del archivo PFX o P12, con la clave privada y el certificado
     *
     * @throws CpeException Si la contraseña es incorrecta, o el archivo no es válido
     */
    public static function fromPfx(string $pfx, string $password): self
    {
        // El motivo se lee de los errores de OpenSSL: descartar los de llamadas anteriores.
        self::clearErrors();

        if (!openssl_pkcs12_read($pfx, $content, $password)) {
            $error = (string)openssl_error_string();
            self::clearErrors();

            throw new CpeException(self::describePfxError($error));
        }
        if (!isset($content['pkey'], $content['cert'])) {
            throw new CpeException('El PFX no contiene la clave privada con su certificado.');
        }

        return self::fromPem($content['pkey'].$content['cert']);
    }

    private static function clearErrors(): void
    {
        while (openssl_error_string() !== false);
    }

    private static function describePfxError(string $error): string
    {
        return match (true) {
            str_contains($error, 'mac verify failure') => 'La contraseña del PFX es incorrecta.',
            str_contains($error, 'unsupported') => 'El PFX usa un cifrado antiguo que OpenSSL 3 no admite. Convertirlo con'
                .' `openssl pkcs12 -legacy -in certificado.pfx -nodes -out certificado.pem` y usar Certificate::fromPem().',
            default => 'El contenido no es un archivo PFX válido.',
        };
    }

    public function sign(string $xml): string
    {
        return (string)$this->signer->signXml($xml);
    }
}
