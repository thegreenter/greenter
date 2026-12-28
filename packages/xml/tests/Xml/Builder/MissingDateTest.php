<?php

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use Greenter\Builder\BuilderInterface;
use Greenter\Exception\GreenterException;
use Greenter\Exception\MissingDateException;
use Greenter\Xml\Builder\DespatchBuilder;
use Greenter\Xml\Builder\InvoiceBuilder;
use Greenter\Xml\Builder\NoteBuilder;
use Greenter\Xml\Builder\PerceptionBuilder;
use Greenter\Xml\Builder\RetentionBuilder;
use Greenter\Xml\Builder\SummaryBuilder;
use Greenter\Xml\Builder\VoidedBuilder;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\Generator\InvoicePagoCreditoStore;
use Tests\Fixtures\Generator\InvoiceStore;
use Tests\Fixtures\Generator\NoteStore;
use Tests\Fixtures\Generator\PerceptionStore;
use Tests\Fixtures\Generator\RetentionStore;
use Tests\Fixtures\Generator\ReversionStore;
use Tests\Fixtures\Generator\SummaryStore;
use Tests\Fixtures\Generator\VoidedStore;
use Twig\Error\RuntimeError;

class MissingDateTest extends TestCase
{
    use SharedBuilderTrait;

    /**
     * @dataProvider requiredDateProvider
     *
     * @param class-string<BuilderInterface> $builder
     */
    public function testRequiredDate(string $store, string $builder, string $field, string $message, ?callable $getOwner = null): void
    {
        $document = $this->createDocument($store);
        $this->removeDate($getOwner === null ? $document : $getOwner($document), $field);

        try {
            (new $builder())->build($document);
        } catch (MissingDateException $e) {
            $this->assertInstanceOf(GreenterException::class, $e);
            $this->assertInstanceOf(RuntimeError::class, $e->getPrevious());
            $this->assertMatchesRegularExpression($message, $e->getMessage());

            return;
        }

        $this->fail('Se esperaba MissingDateException');
    }

    public function requiredDateProvider(): array
    {
        $item = static fn ($doc) => $doc->getItems()[0];

        return [
            'factura' => [InvoiceStore::class, InvoiceBuilder::class, 'fechaEmision', '/ en invoice\.xml\.twig:\d+$/'],
            'nota' => [NoteStore::class, NoteBuilder::class, 'fechaEmision', '/ en nota(cr|db)\.xml\.twig:\d+$/'],
            'guía' => [DespatchStore::class, DespatchBuilder::class, 'fechaEmision', '/ en despatch\.xml\.twig:\d+$/'],
            'resumen' => [SummaryStore::class, SummaryBuilder::class, 'fechaEmision', '/fechaEmision.* en summary\.xml\.twig:\d+$/'],
            'resumen, documentos' => [SummaryStore::class, SummaryBuilder::class, 'fechaDocumentos', '/ en summary\.xml\.twig:\d+$/'],
            'baja' => [VoidedStore::class, VoidedBuilder::class, 'fechaEmision', '/fechaEmision.* en voided\.xml\.twig:\d+$/'],
            'baja, documentos' => [VoidedStore::class, VoidedBuilder::class, 'fechaDocumentos', '/ en voided\.xml\.twig:\d+$/'],
            'reversión' => [ReversionStore::class, VoidedBuilder::class, 'fechaEmision', '/fechaEmision.* en voided\.xml\.twig:\d+$/'],
            'retención' => [RetentionStore::class, RetentionBuilder::class, 'fechaEmision', '/ en retention\.xml\.twig:\d+$/'],
            'retención, documento' => [RetentionStore::class, RetentionBuilder::class, 'fechaEmision', '/ en retention\.xml\.twig:\d+$/', $item],
            'retención, pago' => [RetentionStore::class, RetentionBuilder::class, 'fecha', '/ en retention\.xml\.twig:\d+$/', static fn ($doc) => $item($doc)->getPago()],
            'percepción' => [PerceptionStore::class, PerceptionBuilder::class, 'fechaEmision', '/ en perception\.xml\.twig:\d+$/'],
            'percepción, cobro' => [PerceptionStore::class, PerceptionBuilder::class, 'fecha', '/ en perception\.xml\.twig:\d+$/', static fn ($doc) => $item($doc)->getCobro()],
        ];
    }

    /**
     * @dataProvider optionalDateProvider
     *
     * @param class-string<BuilderInterface> $builder
     */
    public function testOptionalDateIsOmitted(string $store, string $builder, string $field, string $tag, ?callable $getOwner = null): void
    {
        $document = $this->createDocument($store);
        $before = substr_count((string)(new $builder())->build($document), "<$tag>");
        $this->removeDate($getOwner === null ? $document : $getOwner($document), $field);

        $after = substr_count((string)(new $builder())->build($document), "<$tag>");

        $this->assertSame($before - 1, $after);
    }

    public function optionalDateProvider(): array
    {
        return [
            'vencimiento' => [InvoiceStore::class, InvoiceBuilder::class, 'fechaVencimiento', 'cbc:DueDate'],
            'cuota' => [InvoicePagoCreditoStore::class, InvoiceBuilder::class, 'fechaPago', 'cbc:PaymentDueDate', static fn ($doc) => $doc->getCuotas()[0]],
            'retención' => [RetentionStore::class, RetentionBuilder::class, 'fechaRetencion', 'sac:SUNATRetentionDate', static fn ($doc) => $doc->getItems()[0]],
        ];
    }

    /**
     * Simula que no se informó la fecha.
     */
    private function removeDate(object $owner, string $field): void
    {
        $class = new ReflectionClass($owner);
        while (!$class->hasProperty($field)) {
            $class = $class->getParentClass();
        }
        $property = $class->getProperty($field);
        $property->setAccessible(true);
        $this->assertNotNull($property->getValue($owner));
        $property->setValue($owner, null);
    }
}
