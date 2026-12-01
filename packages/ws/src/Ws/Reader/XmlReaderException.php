<?php

declare(strict_types=1);

namespace Greenter\Ws\Reader;

use Greenter\Exception\GreenterException;
use Greenter\XmlUtils\InvalidXmlException;

/**
 * XML inválido o no soportado.
 */
class XmlReaderException extends InvalidXmlException implements GreenterException
{
}
