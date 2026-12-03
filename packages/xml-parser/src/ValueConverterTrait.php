<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\TimeZonePe;

/**
 * Conversión de los valores leídos del XML.
 *
 * Las fechas se interpretan en la hora de Perú (America/Lima), como las escribe greenter/xml, sin importar la zona
 * horaria del servidor.
 *
 * @internal
 */
trait ValueConverterTrait
{
    /**
     * @param string|null $date Fecha (Y-m-d)
     * @param string|null $time Hora (H:i:s)
     */
    private function toDate(?string $date, ?string $time = null): ?DateTime
    {
        $date = $date !== null ? trim($date) : '';
        if ($date === '') {
            return null;
        }

        $time = $time !== null ? trim($time) : '';

        return new DateTime($time !== '' ? $date.' '.$time : $date, new DateTimeZone(TimeZonePe::DEFAULT));
    }

    private function toFloat(?string $value): ?float
    {
        return $value !== null && trim($value) !== '' ? (float)$value : null;
    }

    private function toInt(?string $value): ?int
    {
        return $value !== null && trim($value) !== '' ? (int)$value : null;
    }

    /**
     * Código numérico de un catálogo (p. ej. tributo 1000) como clave de una tabla: PHP guarda las claves '1000',
     * '9996'... como int. Solo convierte los enteros escritos como lo haría PHP (sin ceros a la izquierda ni
     * espacios internos); cualquier otro valor da -1, que no es clave de ninguna tabla.
     */
    private function toCodeKey(?string $value): int
    {
        $value = trim((string)$value);

        return (string)(int)$value === $value ? (int)$value : -1;
    }

    /**
     * Serie y correlativo (o tipo, fecha y correlativo del resumen y la baja) del cbc:ID.
     *
     * @return array<int, string|null>
     */
    private function splitId(?string $id, int $parts): array
    {
        return array_pad(explode('-', (string)$id, $parts), $parts, null);
    }
}
