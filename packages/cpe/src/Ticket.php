<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Stringable;

/**
 * Ticket de un envío que SUNAT procesa después (resúmenes, bajas, reversiones y guías).
 *
 * Recuerda el servicio que lo emitió. Guardarlo como texto, ejm: `fe:1700000000001`.
 */
final class Ticket implements Stringable
{
    public function __construct(
        public readonly Service $service,
        public readonly string $number
    ) {
    }

    /**
     * @throws CpeException Si el texto no tiene el formato `servicio:número`
     */
    public static function parse(string $ticket): self
    {
        [$prefix, $number] = explode(':', $ticket, 2) + [1 => ''];
        $service = Service::tryFrom($prefix);
        if ($service === null || $number === '') {
            throw new CpeException("Ticket '$ticket' no válido, debe tener el formato servicio:número (ejm: fe:1700000000001).");
        }

        return new self($service, $number);
    }

    public function __toString(): string
    {
        return $this->service->value.':'.$this->number;
    }
}
