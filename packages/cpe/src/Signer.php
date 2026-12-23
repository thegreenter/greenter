<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Firma el XML de un comprobante. Implementarla para firmar con un HSM o un servicio externo.
 */
interface Signer
{
    /**
     * @return string XML firmado
     */
    public function sign(string $xml): string;
}
