<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Cpe\Certificate;
use Greenter\Cpe\CpeException;
use OpenSSLCertificateSigningRequest;

/**
 * Crea un certificado autofirmado, en memoria.
 *
 * @internal
 */
final class FakeCertificate
{
    /**
     * @param array<string, mixed> $options Configuración de OpenSSL (ejm: `config`, la ruta de openssl.cnf)
     *
     * @throws CpeException Si OpenSSL no puede crearlo
     */
    public static function create(array $options = []): Certificate
    {
        $options += ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];

        // Sin openssl.cnf (habitual en Windows) estas funciones devuelven false.
        $key = @openssl_pkey_new($options);
        $request = $key !== false ? @openssl_csr_new(['commonName' => 'FakeSunat'], $key, $options) : false;
        $certificate = $request instanceof OpenSSLCertificateSigningRequest
            ? @openssl_csr_sign($request, null, $key, 1, $options)
            : false;
        if ($certificate === false
            || !openssl_x509_export($certificate, $pem)
            || !@openssl_pkey_export($key, $privateKey, null, $options)) {
            throw new CpeException(
                'OpenSSL no pudo crear el certificado de prueba (revisar openssl.cnf). Indicar uno en new FakeSunat($certificate).'
            );
        }

        return Certificate::fromPem($privateKey.$pem);
    }
}
