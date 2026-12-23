<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use Closure;
use Greenter\Cpe\Certificate;
use Greenter\Cpe\Service;
use Greenter\Cpe\SoapGateway;
use Greenter\Cpe\Sunat;
use Greenter\Model\DocumentInterface;
use Greenter\Ws\Services\WsClientInterface;
use Greenter\Ws\Zip\ZipFly;
use Tests\Fixtures\GeneratorFactory;

trait CpeTestTrait
{
    private static ?string $pem = null;

    /**
     * Certificado de prueba autofirmado, con su clave privada.
     */
    private static function pem(): string
    {
        return self::$pem ??= self::createPem()['pem'];
    }

    /**
     * @return array{key: string, cert: string, pem: string}
     */
    private static function createPem(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'GREENTER TEST', 'countryName' => 'PE'], $key);
        openssl_x509_export(openssl_csr_sign($csr, null, $key, 30), $cert);
        openssl_pkey_export($key, $privateKey);

        return ['key' => $privateKey, 'cert' => $cert, 'pem' => $privateKey.$cert];
    }

    private function document(string $store): DocumentInterface
    {
        return (new GeneratorFactory())->create('Tests\\Fixtures\\Generator\\'.$store)->create();
    }

    /**
     * @param Closure(string, string, array): object $handler Recibe la url, la operación y los parámetros
     */
    private function sunat(Closure $handler): Sunat
    {
        $createClient = static fn (string $endpoint): WsClientInterface => new class($endpoint, $handler) implements WsClientInterface {
            public function __construct(private string $endpoint, private Closure $handler)
            {
            }

            public function call($function, $arguments)
            {
                return ($this->handler)($this->endpoint, $function, $arguments['parameters']);
            }
        };

        $endpoints = [Service::Factura->value => 'url-fe', Service::OtrosCpe->value => 'url-otros', SoapGateway::CDR => 'url-cdr'];

        return new Sunat(
            Certificate::fromPem(self::pem()),
            new SoapGateway($endpoints, $createClient)
        );
    }

    /**
     * @param string[] $notes
     */
    private static function cdrZip(string $code, string $description = 'Descripción', array $notes = []): string
    {
        $notesXml = implode('', array_map(static fn (string $note) => "<cbc:Note>$note</cbc:Note>", $notes));
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ar:ApplicationResponse xmlns:ar="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">$notesXml<cac:DocumentResponse><cac:Response><cbc:ReferenceID>F001-1</cbc:ReferenceID><cbc:ResponseCode>$code</cbc:ResponseCode><cbc:Description>$description</cbc:Description></cac:Response></cac:DocumentResponse></ar:ApplicationResponse>
XML;

        return (string)(new ZipFly())->compress('R-cdr.xml', $xml);
    }
}
