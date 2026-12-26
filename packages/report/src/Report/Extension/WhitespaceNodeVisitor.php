<?php

declare(strict_types=1);

namespace Greenter\Report\Extension;

use Twig\Environment;
use Twig\Node\Node;
use Twig\Node\TextNode;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Reduce los espacios en blanco consecutivos a uno al compilar las plantillas de este paquete.
 *
 * No los elimina: en HTML un espacio entre etiquetas puede ser visible, varios se muestran como uno solo.
 * Los valores del documento y las plantillas propias (que pueden incluir <pre> o <script>) no se modifican.
 *
 * @internal
 */
final class WhitespaceNodeVisitor implements NodeVisitorInterface
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = realpath($directory).DIRECTORY_SEPARATOR;
    }

    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof TextNode && $this->isPackageTemplate($node)) {
            // Conserva los saltos de línea para no generar una sola línea muy larga
            $node->setAttribute('data', preg_replace(
                ['/[ \t]*[\r\n][ \t\r\n]*/', '/[ \t]{2,}/'],
                ["\n", ' '],
                $node->getAttribute('data')
            ));
        }

        return $node;
    }

    public function leaveNode(Node $node, Environment $env): ?Node
    {
        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }

    private function isPackageTemplate(TextNode $node): bool
    {
        $path = realpath((string)$node->getSourceContext()?->getPath());

        return $path !== false && str_starts_with($path, $this->directory);
    }
}
