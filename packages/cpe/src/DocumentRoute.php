<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Builder\BuilderInterface;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Note;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\Voided;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Xml\Builder\DespatchBuilder;
use Greenter\Xml\Builder\InvoiceBuilder;
use Greenter\Xml\Builder\NoteBuilder;
use Greenter\Xml\Builder\PerceptionBuilder;
use Greenter\Xml\Builder\RetentionBuilder;
use Greenter\Xml\Builder\SummaryBuilder;
use Greenter\Xml\Builder\VoidedBuilder;

/**
 * Cómo se genera y se envía cada tipo de documento. Único lugar que lo define.
 *
 * @internal
 */
final class DocumentRoute
{
    /**
     * @param class-string<BuilderInterface> $builder
     * @param bool $usesTicket SUNAT responde con un ticket en lugar del CDR
     */
    private function __construct(
        public readonly string $builder,
        public readonly Service $service,
        public readonly bool $usesTicket
    ) {
    }

    /**
     * @param string $class Clase del modelo o una subclase
     *
     * @throws DocumentNoSupportException
     */
    public static function for(string $class): self
    {
        // Reversion antes que Voided, su clase base.
        return match (true) {
            is_a($class, Invoice::class, true) => new self(InvoiceBuilder::class, Service::Factura, false),
            is_a($class, Note::class, true) => new self(NoteBuilder::class, Service::Factura, false),
            is_a($class, Summary::class, true) => new self(SummaryBuilder::class, Service::Factura, true),
            is_a($class, Reversion::class, true) => new self(VoidedBuilder::class, Service::OtrosCpe, true),
            is_a($class, Voided::class, true) => new self(VoidedBuilder::class, Service::Factura, true),
            is_a($class, Retention::class, true) => new self(RetentionBuilder::class, Service::OtrosCpe, false),
            is_a($class, Perception::class, true) => new self(PerceptionBuilder::class, Service::OtrosCpe, false),
            is_a($class, Despatch::class, true) => new self(DespatchBuilder::class, Service::Guia, true),
            default => throw new DocumentNoSupportException("Documento no soportado: $class"),
        };
    }
}
