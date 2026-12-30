<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 20/01/2018
 * Time: 02:21 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Report;

use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\Generator\InvoiceStore;
use Tests\Fixtures\Generator\NoteStore;
use Tests\Fixtures\Generator\PerceptionStore;
use Tests\Fixtures\Generator\RetentionStore;
use Tests\Fixtures\Generator\ReversionStore;
use Tests\Fixtures\Generator\SummaryStore;
use Tests\Fixtures\Generator\VoidedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Summary\SummaryGratuitas;
use PHPUnit\Framework\TestCase;

class HtmlReportTest extends TestCase
{
    use HtmlReportTrait;
    use SharedBuilderTrait;

    /**
     * @dataProvider provideDocs
     * @param DocumentInterface $document
     */
    public function testGenInvoiceReport(DocumentInterface $document)
    {
        $report = $this->getReporter();
        $report->setTemplate('invoice.html.twig');

        $html = $report->render($document, $this->getParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenVoidedReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('voided.html.twig');

        $document = $this->createDocument(VoidedStore::class);
        $html = $report->render($document, $this->getDefaultParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenReversionReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('voided.html.twig');

        $document = $this->createDocument(ReversionStore::class);
        $html = $report->render($document, $this->getDefaultParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenSummaryReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('summary.html.twig');

        $document = $this->createDocument(SummaryStore::class);
        $html = $report->render($document, $this->getDefaultParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenRetentionReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('retention.html.twig');

        $document = $this->createDocument(RetentionStore::class);
        $html = $report->render($document, $this->getDefaultParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenPerceptionReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('perception.html.twig');

        $document = $this->createDocument(PerceptionStore::class);
        $html = $report->render($document, $this->getDefaultParamters());
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    public function testGenDespatchReport()
    {
        $report = $this->getReporter();
        $report->setTemplate('despatch.html.twig');

        $document = $this->createDocument(DespatchStore::class);
        $parameters = $this->getDefaultParamters();
        unset($parameters['user']['footer']);
        $html = $report->render($document, $parameters);
        $this->assertNotEmpty($html);
        $this->showResult($document->getName(), $html);
    }

    /**
     * Dompdf no divide una celda entre páginas: con todo el contenido en una tabla, el PDF sale incompleto.
     *
     * @dataProvider provideTemplates
     */
    public function testContentIsNotInsideTable(string $store, string $template)
    {
        $report = $this->getReporter();
        $report->setTemplate($template);
        $html = $report->render($this->createDocument($store), $this->getParamters());

        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);

        $this->assertSame(0, $xpath->query('//body/table')->length);
        $this->assertSame(1, $xpath->query('//body/div')->length);
        $rows = $xpath->query('//body/div/div[@class="tabla_borde"]/table//tr[@class="border_top"]');
        $this->assertGreaterThan(0, $rows->length);
    }

    public function testInstallmentsAreNotInsideTotalsTable()
    {
        $invoice = $this->createDocument(InvoiceStore::class);
        $invoice->setCuotas([(new Cuota())->setMonto(7001)->setFechaPago(new \DateTime('2027-01-01'))]);
        $html = $this->getReporter()->render($invoice, $this->getParamters());

        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        $cells = (new \DOMXPath($dom))->query('//body/div/table/tbody/tr/td[contains(., "7001.00")]');

        $this->assertSame(1, $cells->length);
        $this->assertStringNotContainsString('Precio Venta', $cells->item(0)->textContent);
    }

    public function testDetractionIsInSoles()
    {
        $invoice = $this->createDocument(InvoiceStore::class);
        $invoice->setMoneda('USD')
            ->setDetraccion((new Detraction())->setPorcentaje(12)->setMonto(456.78));

        $row = $this->findRow($this->getReporter()->render($invoice, $this->getParamters()), 'Detracción');

        $this->assertStringContainsString('S/', $row);
        $this->assertStringNotContainsString('$', $row);
        $this->assertStringContainsString('456.78', $row);
    }

    public function testSummaryShowsFreeOperations()
    {
        $summary = $this->createDocument(SummaryStore::class);
        $summary->getItems()[1]->setGratuitas((new SummaryGratuitas())
            ->setGravadas(10)
            ->setExoneradas(20.5)
            ->setInafectas(30)
            ->setExportacion(40)
            ->setIgv(1.8));
        $report = $this->getReporter();
        $report->setTemplate('summary.html.twig');
        $html = $report->render($summary, $this->getDefaultParamters());

        $row = $this->findRow($html, 'B001-4');
        $this->assertMatchesRegularExpression('/Gratuitas\s+100\.50/', $row);
        $this->assertMatchesRegularExpression('/IGV Gratuito\s+1\.80/', $row);
        $this->assertStringNotContainsString('Gratuit', $this->findRow($html, 'B001-1'));
    }

    private function findRow(string $html, string $text): string
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $rows = (new \DOMXPath($dom))->query('//tr[not(.//tr) and contains(., "'.$text.'")]');
        $this->assertSame(1, $rows->length);

        return $rows->item(0)->textContent;
    }

    public function provideTemplates()
    {
        return [
            [InvoiceStore::class, 'invoice.html.twig'],
            [NoteStore::class, 'invoice.html.twig'],
            [DespatchStore::class, 'despatch.html.twig'],
            [RetentionStore::class, 'retention.html.twig'],
            [PerceptionStore::class, 'perception.html.twig'],
            [SummaryStore::class, 'summary.html.twig'],
            [VoidedStore::class, 'voided.html.twig'],
        ];
    }

    public function provideDocs()
    {
        return [
          [$this->createDocument(InvoiceStore::class)],
          [$this->createDocument(NoteStore::class)]
        ];
    }

    private function getParamters()
    {
        $logo = file_get_contents(__DIR__.'/../Resources/logo.png');

        return [
            'system' => [
                'logo' => $logo,
                'hash' => 'xkhakjjuui293/=33w',
            ],
            'user' => [
                'numIGV' => 18,
                'header' => 'Telf: <b>(056) 123375</b>',
                'extras' => [
                    ['name' => 'CONDICION DE PAGO', 'value' => 'Efectivo'],
                    ['name' => 'VENDEDOR', 'value' => 'GITHUB SELLER'],
                ],
                'footer' => file_get_contents(__DIR__.'/../Resources/footer.html'),
            ]
        ];
    }
}