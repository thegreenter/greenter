<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use Greenter\Exception\GreenterException;
use Greenter\XmlUtils\InvalidXmlException;

/**
 * El contenido a leer no es un XML válido.
 */
class XmlParserException extends InvalidXmlException implements GreenterException
{
}
