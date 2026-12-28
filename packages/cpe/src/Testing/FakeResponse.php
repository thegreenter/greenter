<?php

declare(strict_types=1);

namespace Greenter\Cpe\Testing;

use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\Error;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Ws\Reader\CdrZipReader;
use Greenter\Ws\Zip\ZipFly;

/**
 * Respuesta simulada, en el formato de `greenter/ws`.
 *
 * @internal
 */
final class FakeResponse
{
    private const CDR = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<ar:ApplicationResponse xmlns:ar="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">%s<cac:DocumentResponse><cac:Response><cbc:ReferenceID>%s</cbc:ReferenceID><cbc:ResponseCode>%s</cbc:ResponseCode><cbc:Description>%s</cbc:Description></cac:Response></cac:DocumentResponse></ar:ApplicationResponse>
XML;

    /**
     * @param list<string> $notes   Observaciones del CDR
     * @param bool         $isError La respuesta es un error, sin CDR
     * @param bool         $hasCdr  La respuesta incluye el CDR
     * @param string|null  $onlyFor Única operación a la que aplica: `send`, `status` o `cdr`
     */
    private function __construct(
        private readonly string $code,
        private readonly string $message = '',
        private readonly array $notes = [],
        private readonly bool $isError = false,
        private readonly bool $hasCdr = false,
        public readonly ?string $onlyFor = null
    ) {
    }

    /**
     * SUNAT responde con un CDR.
     *
     * @param list<string> $notes Observaciones del CDR
     */
    public static function cdr(string $code, string $message, array $notes = []): self
    {
        return new self($code, $message, $notes, hasCdr: true);
    }

    /**
     * SUNAT responde con un error, o no responde: no hay CDR.
     */
    public static function error(string $code, string $message): self
    {
        return new self($code, $message, isError: true);
    }

    /**
     * Una consulta responde solo con un código de estado ({@see \Greenter\Cpe\SunatCodes}), sin CDR.
     *
     * @param string $operation Consulta a la que aplica: `status` o `cdr`
     */
    public static function statusCode(string $code, string $operation): self
    {
        return new self($code, onlyFor: $operation);
    }

    public function isAccepted(): bool
    {
        return $this->hasCdr && $this->code === '0';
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
        if ($this->isError) {
            $result->setError(new Error($this->code, $this->message));

            return $result;
        }
        if (!$this->hasCdr) {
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
}
