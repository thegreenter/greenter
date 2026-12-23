<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Exception\GreenterException;
use LogicException;

/**
 * Error de configuración o de uso (certificado inválido, documento incompleto, ticket mal formado).
 *
 * Las respuestas de SUNAT, incluidos los rechazos y los errores de conexión, no lanzan excepciones: ver {@see Result}.
 */
final class CpeException extends LogicException implements GreenterException
{
}
