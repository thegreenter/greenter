<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use Greenter\Exception\GreenterException;
use Greenter\XmlUtils\InvalidXmlException;

/**
 * El contenido a leer no es un XML válido o no es un comprobante soportado (ejm: factura UBL 2.0 o guía
 * de remisión anterior a 2022).
 */
class XmlParserException extends InvalidXmlException implements GreenterException
{
}
