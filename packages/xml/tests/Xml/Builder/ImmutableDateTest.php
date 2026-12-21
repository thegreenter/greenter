<?php

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use DateTimeImmutable;
use DateTimeZone;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\Generator\InvoiceFullStore;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\Invoice;
use Greenter\Xml\Builder\DespatchBuilder;
use Greenter\Xml\Builder\InvoiceBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Las fechas de los modelos aceptan DateTimeImmutable al generar el XML.
 */
class ImmutableDateTest extends TestCase
{
    use SharedBuilderTrait;

    public function testDespatchShipmentDates(): void
    {
        /** @var Despatch $despatch */
        $despatch = $this->createDocument(DespatchStore::class);
        $despatch->getEnvio()
            ->setFechaTraslado($this->date('2026-11-30'))
            ->setFechaEntrega($this->date('2026-12-01'));

        $xml = (string)(new DespatchBuilder(['cache' => false]))->build($despatch);

        $this->assertStringContainsString('<cbc:StartDate>2026-11-30</cbc:StartDate>', $xml);
    }

    public function testInvoiceDetailAttributeDates(): void
    {
        /** @var Invoice $invoice */
        $invoice = $this->createDocument(InvoiceFullStore::class);
        $invoice->getItems()[0]->setAtributos([
            (new DetailAttribute())
                ->setCodigo('3050')
                ->setNombre('Fecha de inicio')
                ->setFechaInicio($this->date('2026-11-29'))
                ->setHoraInicio($this->date('2026-11-29 10:30:00'))
                ->setFechaFin($this->date('2026-12-29')),
        ]);

        $xml = (string)(new InvoiceBuilder(['cache' => false]))->build($invoice);

        $this->assertStringContainsString('<cbc:StartDate>2026-11-29</cbc:StartDate>', $xml);
        $this->assertStringContainsString('<cbc:StartTime>10:30:00</cbc:StartTime>', $xml);
        $this->assertStringContainsString('<cbc:EndDate>2026-12-29</cbc:EndDate>', $xml);
    }

    /**
     * Las plantillas usan la zona horaria de Lima.
     */
    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value, new DateTimeZone('America/Lima'));
    }
}
