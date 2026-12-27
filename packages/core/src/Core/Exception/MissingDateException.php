<?php

declare(strict_types=1);

namespace Greenter\Exception;

use LogicException;

/**
 * El documento no tiene una fecha obligatoria (ejm: `fechaEmision`).
 */
final class MissingDateException extends LogicException implements GreenterException
{
}
