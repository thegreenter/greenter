<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 09/08/2017
 * Time: 19:23.
 */

declare(strict_types=1);

namespace Greenter\Xml\Builder;

use Greenter\Exception\MissingDateException;
use Greenter\Model\TimeZonePe;
use Greenter\Xml\Filter\FormatFilter;
use Greenter\Xml\Twig\TemplateLoader;
use Greenter\Xml\Twig\WhitespaceNodeVisitor;
use Throwable;
use Twig\Environment;
use Twig\Error\RuntimeError;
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
     *
     * @throws MissingDateException Si falta una fecha obligatoria
     */
    public function render($template, $doc): string
    {
        try {
            return trim($this->twig->render($template, [
                'doc' => $doc,
            ]));
        } catch (RuntimeError $e) {
            throw $this->unwrapException($e);
        }
    }

    /**
     * Twig envuelve las excepciones de los filtros: recupera MissingDateException e indica la plantilla y la línea.
     */
    private function unwrapException(RuntimeError $error): Throwable
    {
        $previous = $error->getPrevious();
        if (!$previous instanceof MissingDateException) {
            return $error;
        }

        $location = $error->getSourceContext()?->getName().':'.$error->getTemplateLine();

        return new MissingDateException($previous->getMessage().' en '.$location, 0, $error);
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
        $twig->addFilter(new TwigFilter('date', [FormatFilter::class, 'date'], ['needs_environment' => true]));
    }
}
