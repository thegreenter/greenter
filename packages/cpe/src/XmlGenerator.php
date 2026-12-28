<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Greenter\Builder\BuilderInterface;
use Greenter\Model\DocumentInterface;
use Greenter\Ws\Builder\DocumentNoSupportException;

/**
 * Genera el XML sin firmar de un documento. No necesita certificado ni Clave SOL.
 */
final class XmlGenerator
{
    /**
     * @var array<string, BuilderInterface>
     */
    private array $builders = [];

    /**
     * @param string|null $cacheDir Directorio para las plantillas compiladas, recomendado en producción
     */
    public function __construct(private readonly ?string $cacheDir = null)
    {
    }

    /**
     * @throws CpeException               Si faltan datos que identifican al documento
     * @throws DocumentNoSupportException Si el documento no está soportado
     */
    public function build(DocumentInterface $document): string
    {
        $class = DocumentType::of($document::class)->builder();
        DocumentIdentity::assertComplete($document);

        $this->builders[$class] ??= new $class(['cache' => $this->cacheDir ?? false]);

        return (string)$this->builders[$class]->build($document);
    }
}
