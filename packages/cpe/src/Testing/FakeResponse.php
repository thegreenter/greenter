<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Cpe\ErrorType;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\Error;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Ws\Reader\CdrZipReader;
use Greenter\Ws\Services\CustomErrorCodes;
use Greenter\Ws\Zip\ZipFly;

/**
 * Respuesta simulada, en el formato de `greenter/ws`.
 *
 * @internal
 */
final class FakeResponse
{
    public const PENDING = '98';

    /**
     * Aceptado, en la consulta de CDR.
     */
    public const REGISTERED = '0001';

    private const CDR = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<ar:ApplicationResponse xmlns:ar="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">%s<cac:DocumentResponse><cac:Response><cbc:ReferenceID>%s</cbc:ReferenceID><cbc:ResponseCode>%s</cbc:ResponseCode><cbc:Description>%s</cbc:Description></cac:Response></cac:DocumentResponse></ar:ApplicationResponse>
XML;

    /**
     * @param string       $code      Código del CDR, o de una respuesta sin CDR: `PENDING` o `REGISTERED`
     * @param list<string> $notes     Observaciones del CDR
     * @param string|null  $error     Código del error, si no hay CDR
     * @param string|null  $operation Única operación a la que aplica: `send`, `status` o `cdr`
     */
    public function __construct(
        public readonly string $code = '',
        private readonly string $message = '',
        private readonly array $notes = [],
        private readonly ?string $error = null,
        public readonly ?string $operation = null
    ) {
    }

    public function isAccepted(): bool
    {
        return $this->code === '0';
    }

    /**
     * @template T of BillResult
     *
     * @param T      $result
     * @param string $reference Comprobante o ticket al que responde
     *
     * @return T
     */
    public function fill(BillResult $result, string $reference): BillResult
    {
        if ($this->error !== null) {
            $result->setError(new Error($this->error, $this->message));

            return $result;
        }
        if ($this->operation !== null) {
            if ($result instanceof StatusResult || $result instanceof StatusCdrResult) {
                $result->setCode($this->code);
            }

            return $result;
        }

        $zip = $this->createCdr($reference);
        $result->setCdrZip($zip)
            ->setCdrResponse((new CdrZipReader())->read($zip))
            ->setSuccess(true);

        return $result;
    }

    private function createCdr(string $reference): string
    {
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_XML1);
        $notes = array_map(static fn (string $note): string => '<cbc:Note>'.$escape($note).'</cbc:Note>', $this->notes);
        $xml = sprintf(self::CDR, implode('', $notes), $escape($reference), $this->code, $escape($this->message));

        return (string)(new ZipFly())->compress("R-$reference.xml", $xml);
    }

    public static function errorCode(ErrorType $type): string
    {
        return match ($type) {
            ErrorType::Connection => CustomErrorCodes::CONNECTION_CODE,
            ErrorType::Credentials => CustomErrorCodes::UNAUTHORIZED_CODE,
            ErrorType::Service => '0109',
            ErrorType::NotFound => '0127',
            ErrorType::Request => '0306',
        };
    }
}
