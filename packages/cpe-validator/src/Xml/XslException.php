<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Xml;

use RuntimeException;

/**
 * El XSL de validación no se puede cargar, compilar o ejecutar: el comprobante no se llegó a validar.
 */
class XslException extends RuntimeException
{
}
