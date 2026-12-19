<?php

declare(strict_types=1);

namespace Greenter\Processor;

use Greenter\Exception\GreenterException;
use LogicException;

/**
 * `setCertificate()` solo configura el firmador por defecto; un firmador inyectado se configura por su cuenta.
 */
class SignerNotConfigurableException extends LogicException implements GreenterException
{
    public function __construct()
    {
        parent::__construct(
            'setCertificate() solo aplica al firmador por defecto: configurar el certificado en el firmador '
            .'recibido en el constructor (ejm: SignedXmlSigner::fromCertificate()).'
        );
    }
}
