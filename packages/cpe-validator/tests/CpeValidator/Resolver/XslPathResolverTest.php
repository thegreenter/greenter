<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Resolver;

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
}