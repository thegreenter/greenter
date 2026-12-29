<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Model\Despatch\Despatch;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Sale\BaseSale;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Voided\Voided;
use Greenter\Ws\Builder\DocumentNoSupportException;

/**
 * Datos que forman el nombre de un documento, sin ellos SUNAT no puede identificarlo.
 *
 * @internal
 */
final class DocumentIdentity
{
    /**
     * @throws CpeException               Si faltan datos que identifican al documento
     * @throws DocumentNoSupportException Si el documento no está soportado
     */
    public static function assertComplete(DocumentInterface $document): void
    {
        $missing = array_keys(array_filter(
            self::fields($document),
            static fn (mixed $value): bool => $value === null || $value === ''
        ));

        if ($missing !== []) {
            throw new CpeException('Faltan datos en '.$document::class.': '.implode(', ', $missing).'.');
        }
    }

    /**
     * @return array<string, mixed> Valor de cada dato requerido, según el modelo
     */
    private static function fields(DocumentInterface $document): array
    {
        return match (true) {
            $document instanceof BaseSale, $document instanceof Despatch => [
                'emisor' => $document->getEmisor(),
                'tipoDoc' => $document->getTipoDoc(),
                'serie' => $document->getSerie(),
                'correlativo' => $document->getCorrelativo(),
                'fechaEmision' => $document->getFechaEmision(),
            ],
            $document instanceof Retention, $document instanceof Perception => [
                'emisor' => $document->getEmisor(),
                'serie' => $document->getSerie(),
                'correlativo' => $document->getCorrelativo(),
                'fechaEmision' => $document->getFechaEmision(),
            ],
            // Resúmenes, bajas y reversiones: su nombre se forma con la fecha y el correlativo.
            $document instanceof Summary, $document instanceof Voided => [
                'emisor' => $document->getEmisor(),
                'correlativo' => $document->getCorrelativo(),
                'fechaEmision' => $document->getFechaEmision(),
            ],
            default => throw new DocumentNoSupportException('Documento no soportado: '.$document::class),
        };
    }
}
