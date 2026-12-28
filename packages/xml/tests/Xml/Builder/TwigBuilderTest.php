<?php

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use Greenter\Model\Sale\Invoice;
use Greenter\Xml\Builder\InvoiceBuilder;
use Greenter\Xml\Builder\TwigBuilder;
use Greenter\Xml\Twig\TemplateLoader;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\InvoiceStore;
use Twig\Environment;
use Twig\Error\RuntimeError;

class TwigBuilderTest extends TestCase
{
    use SharedBuilderTrait;

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/greenter-xml-'.bin2hex(random_bytes(6));
        mkdir($this->dir.'/templates', 0700, true);
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->dir);
    }

    public function testValuesWithTagsKeepWhitespace(): void
    {
        /** @var Invoice $invoice */
        $invoice = $this->createDocument(InvoiceStore::class);
        $invoice->getItems()[0]->setDescripcion('TUBO <A>  <B> 1/2');

        $xml = (string)(new InvoiceBuilder())->build($invoice);

        $this->assertStringContainsString('<cbc:Description><![CDATA[TUBO <A>  <B> 1/2]]></cbc:Description>', $xml);
    }

    /**
     * @dataProvider whitespaceProvider
     */
    public function testWhitespaceBetweenTags(string $template, string $expected): void
    {
        file_put_contents($this->dir.'/templates/test.twig', $template);
        $builder = new class($this->dir.'/templates') extends TwigBuilder {
            public function __construct(string $path)
            {
                parent::__construct();
                $this->twig->setLoader(new TemplateLoader($path));
            }
        };

        $this->assertSame($expected, $builder->render('test.twig', (object)['a' => 'x', 'n' => 1.5]));
    }

    public function whitespaceProvider(): array
    {
        return [
            'etiquetas' => ["\n<r>\n  <a/>\n  <b/>\n</r>\n", '<r><a/><b/></r>'],
            'if' => ["<r>\n  {% if doc.a %}\n  <a/>\n  {% endif %}\n</r>", '<r><a/></r>'],
            'for' => ["<r>\n  {% for i in 1..2 %}\n  <a>{{ i }}</a>\n  {% endfor %}\n</r>", '<r><a>1</a><a>2</a></r>'],
            'atributo opcional' => ['<r{% if doc.a %} id="{{ doc.a }}"{% endif %}> <a/></r>', '<r id="x"><a/></r>'],
            'junto a un valor' => ['<r> {{ doc.a }} </r>', '<r> x </r>'],
            'entre valores' => ['<r>{{ doc.a }} {{ doc.a }}</r>', '<r>x x</r>'],
            'texto' => ['<r> hola </r>', '<r> hola </r>'],
            'n_format' => ['<r>{{ doc.n|n_format }}</r>', '<r>1.50</r>'],
        ];
    }

    /**
     * @dataProvider dateTimezoneProvider
     */
    public function testDateFilterTimezone(string $filter, string $expected): void
    {
        file_put_contents($this->dir.'/templates/test.twig', '<a>{{ doc.fecha|'.$filter.' }}</a>');
        $builder = new class($this->dir.'/templates') extends TwigBuilder {
            public function __construct(string $path)
            {
                parent::__construct();
                $this->twig->setLoader(new TemplateLoader($path));
            }
        };

        $doc = (object)['fecha' => new \DateTime('2024-01-01 12:00 +02:00')];

        $this->assertSame('<a>'.$expected.'</a>', $builder->render('test.twig', $doc));
    }

    public function dateTimezoneProvider(): array
    {
        return [
            'por defecto, Lima' => ["date('H:i')", '05:00'],
            'indicada' => ["date('H:i', 'UTC')", '10:00'],
            'con nombre' => ["date(format='H:i', timezone='UTC')", '10:00'],
            'sin convertir' => ["date('H:i', false)", '12:00'],
        ];
    }

    public function testOtherTwigErrorsAreNotChanged(): void
    {
        $builder = new InvoiceBuilder(['strict_variables' => true]);

        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('Neither the property "emisor"');

        $builder->render('invoice.xml.twig', new \stdClass());
    }

    public function testCacheIsNotReusedWhenTemplateChanges(): void
    {
        $file = $this->dir.'/templates/test.twig';
        file_put_contents($file, '<a/>');
        touch($file, 1000000000);
        $this->assertSame('<a/>', $this->renderWithCache());
        $this->assertCount(1, $this->getCompiledFiles());

        $this->assertSame('<a/>', $this->renderWithCache());
        $this->assertCount(1, $this->getCompiledFiles());

        // Composer conserva la fecha de los archivos del paquete
        file_put_contents($file, '<b/>');
        touch($file, 1000000000);
        $this->assertSame('<b/>', $this->renderWithCache());
        $this->assertCount(2, $this->getCompiledFiles());
    }

    private function renderWithCache(): string
    {
        $twig = new Environment(new TemplateLoader($this->dir.'/templates'), ['cache' => $this->dir.'/cache']);

        return $twig->render('test.twig');
    }

    private function getCompiledFiles(): array
    {
        return glob($this->dir.'/cache/*/*.php') ?: [];
    }
}
