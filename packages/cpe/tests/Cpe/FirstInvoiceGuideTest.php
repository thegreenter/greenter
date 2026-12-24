<?php

declare(strict_types=1);

namespace Tests\Greenter\Cpe;

use PHPUnit\Framework\TestCase;

/**
 * Ejecuta el código de `docs/primera-factura.md` tal como está publicado.
 *
 * @group integration
 */
class FirstInvoiceGuideTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/greenter-'.bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    public function testGuide(): void
    {
        $guide = file_get_contents(__DIR__.'/../../docs/primera-factura.md');
        $this->assertSame(1, preg_match('/```php\n(.+?)```/s', $guide, $code));
        $this->assertSame(1, preg_match('/^openssl req .+$/m', $guide, $openssl));

        $autoload = (new \ReflectionClass(\Composer\Autoload\ClassLoader::class))->getFileName();
        $php = str_replace("__DIR__.'/vendor/autoload.php'", var_export(dirname($autoload, 2).'/autoload.php', true), $code[1]);
        file_put_contents($this->dir.'/factura.php', $php);

        $output = [];
        exec('cd '.escapeshellarg($this->dir).' && '.$openssl[0].' 2>&1 && '.escapeshellarg(PHP_BINARY).' factura.php 2>&1', $output);
        $output = implode("\n", $output);

        $this->assertStringContainsString('Aceptada: La Factura numero F001-1, ha sido aceptada', $output);
        $this->assertFileExists($this->dir.'/factura.xml');
        $this->assertFileExists($this->dir.'/cdr.zip');
    }
}
