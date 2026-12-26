<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Resolver;

use Greenter\CpeValidator\Entity\DocumentType;
use Greenter\CpeValidator\Resolver\XslPathResolver;
use PHPUnit\Framework\TestCase;

class XslPathResolverTest extends TestCase
{
    public function testNotFoundPath()
    {
        $resolver = new XslPathResolver(__DIR__);

        $path = $resolver->getPath('00');

        $this->assertNull($path);
    }

    public function testLiquidacionCompra(): void
    {
        $path = (new XslPathResolver('/xsl'))->getPath(DocumentType::LIQUIDACION_COMPRA);

        $this->assertStringEndsWith('2.X/ValidaExprLiq-2.0.1.xsl', (string)$path);
    }
}
