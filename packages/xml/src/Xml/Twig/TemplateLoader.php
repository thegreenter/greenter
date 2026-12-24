<?php

declare(strict_types=1);

namespace Greenter\Xml\Twig;

use Greenter\Xml\Builder\TwigBuilder;
use Twig\Loader\FilesystemLoader;

/**
 * Incluye el contenido de la plantilla en la clave del caché.
 *
 * Twig solo usa la ruta: al actualizar el paquete se seguirían usando las plantillas compiladas
 * de la versión anterior si se conserva el directorio de caché.
 *
 * @internal
 */
final class TemplateLoader extends FilesystemLoader
{
    /**
     * Clases que determinan el código compilado, además de la plantilla.
     */
    private const COMPILER_CLASSES = [TwigBuilder::class, WhitespaceNodeVisitor::class];

    /**
     * @var array<string, string>
     */
    private array $keys = [];

    private static ?string $compilerHash = null;

    public function getCacheKey(string $name): string
    {
        return $this->keys[$name] ??= implode(':', [
            parent::getCacheKey($name),
            hash('xxh128', $this->getSourceContext($name)->getCode()),
            self::$compilerHash ??= self::hashCompiler(),
        ]);
    }

    private static function hashCompiler(): string
    {
        $hashes = array_map(
            static fn (string $class) => hash_file('xxh128', (string)(new \ReflectionClass($class))->getFileName()),
            self::COMPILER_CLASSES
        );

        return implode(':', $hashes);
    }
}
