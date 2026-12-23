<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\DocumentInterface;

/**
 * Identificación de un comprobante con serie y número.
 */
final class DocumentId
{
    /**
     * Datos que forman el nombre del comprobante, sin ellos SUNAT no puede identificarlo.
     */
    private const REQUIRED = ['emisor', 'tipoDoc', 'serie', 'correlativo', 'fechaEmision'];

    private function __construct(
        public readonly string $ruc,
        public readonly string $type,
        public readonly string $series,
        public readonly int $number
    ) {
    }

    /**
     * @param string $name Nombre del comprobante (ejm: `20123456789-01-F001-1`)
     *
     * @throws CpeException Si no es el nombre de un comprobante con serie y número
     */
    public static function parse(string $name): self
    {
        if (preg_match('/^(\d{11})-(\d{2})-([A-Z0-9]{4})-(\d{1,8})$/D', $name, $parts) !== 1) {
            throw new CpeException(
                "'$name' no identifica un comprobante, debe tener el formato RUC-tipo-serie-número (ejm: 20123456789-01-F001-1)."
                .' Los resúmenes y bajas se consultan con su ticket.'
            );
        }

        return new self($parts[1], $parts[2], $parts[3], (int)$parts[4]);
    }

    /**
     * @throws CpeException Si faltan datos, o el documento no tiene serie y número
     */
    public static function fromDocument(DocumentInterface $document): self
    {
        self::assertComplete($document);

        return self::parse($document->getName());
    }

    /**
     * @internal
     *
     * @throws CpeException Si faltan datos que identifican al documento
     */
    public static function assertComplete(DocumentInterface $document): void
    {
        $missing = [];
        foreach (self::REQUIRED as $field) {
            $getter = [$document, 'get'.ucfirst($field)];
            if (is_callable($getter) && in_array($getter(), [null, ''], true)) {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw new CpeException('Faltan datos en '.$document::class.': '.implode(', ', $missing).'.');
        }
    }
}
