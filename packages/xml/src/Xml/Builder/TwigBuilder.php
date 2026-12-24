<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 09/08/2017
 * Time: 19:23.
 */

declare(strict_types=1);

namespace Greenter\Xml\Builder;

use Greenter\Model\TimeZonePe;
use Greenter\Xml\Filter\FormatFilter;
use Greenter\Xml\Twig\TemplateLoader;
use Greenter\Xml\Twig\WhitespaceNodeVisitor;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\TwigFilter;

/**
 * Class TwigBuilder.
 */
class TwigBuilder
{
    /**
     * @var Environment
     */
    protected $twig;

    /**
     * TwigBuilder constructor.
     *
     * @param array $options [optional] Recomendado en producción: 'cache' => '/dir/cache', sin caché las
     *                       plantillas se compilan en cada proceso
     */
    public function __construct(array $options = [])
    {
        $this->twig = $this->createTwig($options);
    }

    /**
     * Get Content XML from template.
     *
     * @param string $template
     * @param object $doc
     *
     * @return string
     */
    public function render($template, $doc): string
    {
        return trim($this->twig->render($template, [
            'doc' => $doc,
        ]));
    }

    private function createTwig(array $options)
    {
        $loader = new TemplateLoader(__DIR__.'/../Templates');

        $twigEnv = new Environment($loader, $options);
        $twigEnv->addNodeVisitor(new WhitespaceNodeVisitor());
        $this->loadFilterAndFunctions($twigEnv);
        $this->configureTimezone($twigEnv);

        return $twigEnv;
    }

    private function configureTimezone(Environment $twig)
    {
        $extension = $twig->getExtension(CoreExtension::class);
        if ($extension instanceof CoreExtension) {
            $extension->setTimezone(TimeZonePe::DEFAULT);
        }
    }

    /**
     * @param Environment $twig
     */
    private function loadFilterAndFunctions(Environment $twig)
    {
        // Métodos estáticos: la plantilla compilada los llama directamente
        $twig->addFilter(new TwigFilter('n_format', [FormatFilter::class, 'number'], ['is_safe' => ['html']]));
        // Sin is_safe: devuelve el valor original si no excede los decimales
        $twig->addFilter(new TwigFilter('n_format_limit', [FormatFilter::class, 'numberLimit']));
    }
}
