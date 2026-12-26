<?php

declare(strict_types=1);

namespace Tests\Greenter\Report\Render;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Greenter\Report\Render\QrRender;
use PHPUnit\Framework\TestCase;

class SvgQrRendererTest extends TestCase
{
    /**
     * @dataProvider provideContents
     */
    public function testDrawsAllModules(string $content): void
    {
        $svg = simplexml_load_string((new QrRender())->getQrUrl($content));

        $this->assertNotFalse($svg);
        $this->assertSame('120', (string)$svg['width']);
        $this->assertSame('120', (string)$svg['height']);

        $matrix = Encoder::encode($content, ErrorCorrectionLevel::Q(), 'UTF-8')->getMatrix();
        $width = $matrix->getWidth();
        // Igual al tamaño: dompdf no aplica la escala del viewBox
        $this->assertSame('0 0 120 120', (string)$svg['viewBox']);
        $this->assertSame('scale('.round(120 / $width, 6).')', (string)$svg->g['transform']);

        $expected = [];
        for ($y = 0; $y < $width; ++$y) {
            for ($x = 0; $x < $width; ++$x) {
                $expected[$y][$x] = $matrix->get($x, $y);
            }
        }

        $this->assertSame($expected, $this->readModules((string)$svg->g->path['d'], $width));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideContents(): array
    {
        return [
            'factura' => ['20000000001|01|F001|123|36.00|236.00|2026-12-26|6|20000000002|'],
            'url de guía' => ['https://e-factura.sunat.gob.pe/v1/descargaqr?hashqr='.str_repeat('aB3/x9Zk', 12)],
            'utf-8' => ['Señor Ñandú'],
        ];
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function readModules(string $path, int $width): array
    {
        $modules = array_fill(0, $width, array_fill(0, $width, 0));
        $count = preg_match_all('/M(\d+) (\d+)h(\d+)v1h-\3z/', $path, $rects, PREG_SET_ORDER);
        $this->assertGreaterThan(0, $count);
        $this->assertSame($path, implode('', array_column($rects, 0)));

        foreach ($rects as [, $x, $y, $length]) {
            for ($i = 0; $i < (int)$length; ++$i) {
                $modules[(int)$y][(int)$x + $i] = 1;
            }
        }

        return $modules;
    }
}
