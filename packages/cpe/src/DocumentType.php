<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Builder\BuilderInterface;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\DocumentInterface;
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
 * Tipo de documento, y cómo se genera y se envía. Único lugar que lo define.
 */
enum DocumentType
{
    /** Facturas y boletas. */
    case Invoice;

    /** Notas de crédito y de débito. */
    case Note;

    /** Resumen diario de boletas. */
    case Summary;

    /** Comunicación de baja. */
    case Voided;

    /** Resumen de reversiones de retenciones y percepciones. */
    case Reversion;

    case Retention;

    case Perception;

    /** Guía de remisión. */
    case Despatch;

    /**
     * @param string $class Clase del modelo o una subclase (ejm: `Invoice::class`)
     *
     * @throws DocumentNoSupportException
     */
    public static function of(string $class): self
    {
        // De la clase hacia sus bases: gana el modelo más cercano (Reversion antes que Voided, su clase base).
        for ($current = $class; is_string($current); $current = get_parent_class($current)) {
            foreach (self::cases() as $type) {
                if ($type->model() === $current) {
                    return $type;
                }
            }
        }

        throw new DocumentNoSupportException("Documento no soportado: $class");
    }

    /**
     * @return class-string<DocumentInterface> Clase del modelo
     */
    public function model(): string
    {
        return match ($this) {
            self::Invoice => Invoice::class,
            self::Note => Note::class,
            self::Summary => Summary::class,
            self::Voided => Voided::class,
            self::Reversion => Reversion::class,
            self::Retention => Retention::class,
            self::Perception => Perception::class,
            self::Despatch => Despatch::class,
        };
    }

    /**
     * Servicio de SUNAT que lo recibe.
     */
    public function service(): Service
    {
        return match ($this) {
            self::Invoice, self::Note, self::Summary, self::Voided => Service::Factura,
            self::Reversion, self::Retention, self::Perception => Service::OtrosCpe,
            self::Despatch => Service::Guia,
        };
    }

    /**
     * SUNAT responde con un ticket en lugar del CDR.
     */
    public function usesTicket(): bool
    {
        return match ($this) {
            self::Summary, self::Voided, self::Reversion, self::Despatch => true,
            self::Invoice, self::Note, self::Retention, self::Perception => false,
        };
    }

    /**
     * @internal
     *
     * @return class-string<BuilderInterface>
     */
    public function builder(): string
    {
        return match ($this) {
            self::Invoice => InvoiceBuilder::class,
            self::Note => NoteBuilder::class,
            self::Summary => SummaryBuilder::class,
            self::Voided, self::Reversion => VoidedBuilder::class,
            self::Retention => RetentionBuilder::class,
            self::Perception => PerceptionBuilder::class,
            self::Despatch => DespatchBuilder::class,
        };
    }
}
