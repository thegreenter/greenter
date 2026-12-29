<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Url de cada servicio SOAP. Sin url, el servicio no está disponible en el entorno.
 *
 * @internal
 */
final class SoapEndpoints
{
    /**
     * @param string|null $cdr Consulta de CDR, no recibe comprobantes
     */
    public function __construct(
        public readonly ?string $factura = null,
        public readonly ?string $otrosCpe = null,
        public readonly ?string $cdr = null
    ) {
    }

    /**
     * @return string|null null si el servicio no se atiende por SOAP en este entorno
     */
    public function of(Service $service): ?string
    {
        return match ($service) {
            Service::Factura => $this->factura,
            Service::OtrosCpe => $this->otrosCpe,
            Service::Guia => null,
        };
    }
}
