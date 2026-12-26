<?php

declare(strict_types=1);

namespace Greenter\Report\Render;

use BaconQrCode\Encoder\QrCode;
use BaconQrCode\Renderer\RendererInterface;

/**
 * Dibuja el QR en SVG con un rectángulo por cada grupo de módulos oscuros contiguos de una fila.
 *
 * Reemplaza a ImageRenderer + SvgImageBackEnd, que calculan el contorno de cada figura: la imagen es la misma,
 * pero tarda mucho menos en generarse.
 *
 * @internal
 */
final class SvgQrRenderer implements RendererInterface
{
    public function __construct(private int $size)
    {
    }

    public function render(QrCode $qrCode): string
    {
        $matrix = $qrCode->getMatrix();
        $width = $matrix->getWidth();

        $path = '';
        foreach ($matrix->getArray() as $y => $row) {
            $column = 0;
            while ($column < $width) {
                if ($row[$column] !== 1) {
                    ++$column;
                    continue;
                }

                $start = $column;
                while ($column < $width && $row[$column] === 1) {
                    ++$column;
                }
                $length = $column - $start;
                $path .= "M{$start} {$y}h{$length}v1h-{$length}z";
            }
        }

        // Escala con transform y no con viewBox: dompdf ignora el viewBox y el QR quedaría más pequeño.
        // crispEdges: sin líneas claras entre las filas al escalar la imagen
        $size = $this->size;
        $scale = round($size / $width, 6);

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<svg xmlns="http://www.w3.org/2000/svg" version="1.1"'
            ." width=\"{$size}\" height=\"{$size}\" viewBox=\"0 0 {$size} {$size}\">"
            ."<rect x=\"0\" y=\"0\" width=\"{$size}\" height=\"{$size}\" fill=\"#ffffff\"/>"
            ."<g transform=\"scale({$scale})\">"
            ."<path shape-rendering=\"crispEdges\" fill=\"#000000\" d=\"{$path}\"/>"
            ."</g></svg>\n";
    }
}
