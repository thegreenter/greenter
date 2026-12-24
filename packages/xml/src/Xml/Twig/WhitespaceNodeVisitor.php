<?php

declare(strict_types=1);

namespace Greenter\Xml\Twig;

use Twig\Environment;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Node\TextNode;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Elimina los espacios en blanco entre etiquetas al compilar la plantilla.
 *
 * Solo modifica el texto de la plantilla, los valores del documento se escriben tal cual.
 *
 * @internal
 */
final class WhitespaceNodeVisitor implements NodeVisitorInterface
{
    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ModuleNode) {
            $this->removeWhitespace($this->getOutputNodes($node));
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

    /**
     * @param array<int, TextNode|PrintNode> $nodes
     */
    private function removeWhitespace(array $nodes): void
    {
        foreach ($nodes as $i => $node) {
            if (!$node instanceof TextNode) {
                continue;
            }

            $text = preg_replace('/>\s+</', '><', $node->getAttribute('data'));
            // Junto a un valor ({{ }}) los espacios son parte del contenido
            if (!(($nodes[$i - 1] ?? null) instanceof PrintNode)) {
                $text = preg_replace('/^\s+(?=<|\z)/', '', $text);
            }
            if (!(($nodes[$i + 1] ?? null) instanceof PrintNode)) {
                $text = preg_replace('/(?<=>)\s+\z/', '', $text);
            }

            $node->setAttribute('data', $text);
        }
    }

    /**
     * @return array<int, TextNode|PrintNode> Textos y valores, en el orden de la plantilla
     */
    private function getOutputNodes(Node $node): array
    {
        if ($node instanceof TextNode || $node instanceof PrintNode) {
            return [$node];
        }

        $nodes = [];
        foreach ($node as $child) {
            array_push($nodes, ...$this->getOutputNodes($child));
        }

        return $nodes;
    }
}
