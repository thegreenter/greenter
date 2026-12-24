<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Exception\GreenterException;
use LogicException;

/**
 * El documento no tiene los datos necesarios, ya tiene importes calculados, o usa algo que aún no se calcula.
 */
final class TotalsException extends LogicException implements GreenterException
{
}
