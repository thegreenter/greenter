<?php

declare(strict_types=1);

namespace Tests\Greenter\Report\Extension;

use Greenter\Report\Extension\WhitespaceNodeVisitor;
use Greenter\Report\HtmlReport;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\InvoiceStore;
use Tests\Greenter\Report\SharedBuilderTrait;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class WhitespaceNodeVisitorTest extends TestCase
{
    use SharedBuilderTrait;

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/greenter-report-'.uniqid('', true);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
    }

    public function testCollapsesTemplateTextOnly(): void
    {
        $this->write('a.twig', "<b>A</b>  <i>à</i>\r\n\t  <p>\n\n  {{ value }}   {{ value }}\n  </p>&nbsp; x");
        $twig = new Environment(new FilesystemLoader($this->directory));
        $twig->addNodeVisitor(new WhitespaceNodeVisitor($this->directory));

        $this->assertSame(
            "<b>A</b> <i>à</i>\n<p>\nx  \n  y x  \n  y\n</p>&nbsp; x",
            $twig->render('a.twig', ['value' => "x  \n  y"])
        );
    }

    public function testKeepsCustomTemplates(): void
    {
        $template = "<pre>\n  a    b\n\n  c\n</pre>";
        $this->write('custom.html.twig', $template);
        $report = new HtmlReport($this->directory);
        $report->setTemplate('custom.html.twig');

        $this->assertSame($template, $report->render($this->createDocument(InvoiceStore::class)));
    }

    public function testKeepsDocumentAndParameterValues(): void
    {
        $invoice = $this->createDocument(InvoiceStore::class);
        $invoice->getItems()[0]->setDescripcion("PROD   1\n\n    DETALLE");
        $html = (new HtmlReport())->render($invoice, [
            'system' => ['logo' => 'GIF'],
            'user' => ['header' => "<pre>a    b\n\n  c</pre>"],
        ]);

        $this->assertStringContainsString("PROD   1\n\n    DETALLE", $html);
        $this->assertStringContainsString("<pre>a    b\n\n  c</pre>", $html);
    }

    private function write(string $name, string $content): void
    {
        file_put_contents($this->directory.'/'.$name, $content);
    }
}
