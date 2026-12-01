<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

use InvalidArgumentException;

/**
 * El contenido no es un XML válido (vacío, mal formado o archivo ilegible).
 */
class InvalidXmlException extends InvalidArgumentException
{
}
