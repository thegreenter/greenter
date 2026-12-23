<?php

declare(strict_types=1);

namespace Tests\Greenter;

use Greenter\Factory\XmlBuilderResolver;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Sale\Note;
use Greenter\Ws\Reader\XmlFilenameExtractor;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\BoletaStore;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\Generator\InvoiceStore;
use Tests\Fixtures\Generator\NoteStore;
use Tests\Fixtures\Generator\PerceptionStore;
use Tests\Fixtures\Generator\RetentionStore;
use Tests\Fixtures\Generator\ReversionStore;
use Tests\Fixtures\Generator\SummaryStore;
use Tests\Fixtures\Generator\VoidedStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * El nombre obtenido del XML generado por las plantillas debe ser el mismo del modelo.
 */
class XmlFilenameTest extends TestCase
{
    /**
     * @dataProvider documentProvider
     */
    public function testFilenameFromGeneratedXml(string $storeClass, ?callable $customize = null): void
    {
        $document = (new GeneratorFactory())->create($storeClass)->create();
        if ($customize) {
            $customize($document);
        }

        $resolver = new XmlBuilderResolver(['cache' => false]);
        $xml = $resolver->find(get_class($document))->build($document);

        $this->assertSame($document->getName(), (new XmlFilenameExtractor())->getFilename($xml));
    }

    public function documentProvider(): array
    {
        return [
            'factura' => [InvoiceStore::class],
            'boleta' => [BoletaStore::class],
            'nota de crédito' => [NoteStore::class],
            'nota de débito' => [NoteStore::class, function (Note $note) {
                $note->setTipoDoc('08')->setCodMotivo('01');
            }],
            'guía remitente' => [DespatchStore::class],
            'guía transportista' => [DespatchStore::class, function (Despatch $despatch) {
                $despatch->setTipoDoc('31')->setSerie('V001');
            }],
            'percepción' => [PerceptionStore::class],
            'retención' => [RetentionStore::class],
            'resumen diario' => [SummaryStore::class],
            'comunicación de baja' => [VoidedStore::class],
            'reversión' => [ReversionStore::class],
        ];
    }
}
