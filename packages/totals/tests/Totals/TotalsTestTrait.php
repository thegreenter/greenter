<?php

declare(strict_types=1);

namespace Tests\Greenter\Totals;

use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;

trait TotalsTestTrait
{
    /**
     * @param array<string, mixed> $fields Campos adicionales, ejm: `['precioUnitario' => 118]`
     */
    private static function line(array $fields): SaleDetail
    {
        $line = (new SaleDetail())->setCodigo('P1')->setDescripcion('PRODUCTO')->setUnidad('NIU');
        foreach ($fields + ['cantidad' => 1, 'afectacionIgv' => '10'] as $field => $value) {
            $line->{'set'.ucfirst($field)}($value);
        }

        return $line;
    }

    private static function price(float $price, string $code = '10', float $quantity = 1): SaleDetail
    {
        return self::line(['precioUnitario' => $price, 'afectacionIgv' => $code, 'cantidad' => $quantity]);
    }

    private static function factor(string $code, float $factor): Charge
    {
        return (new Charge())->setCodigo($code)->setFactor($factor);
    }

    private static function monto(string $code, float $amount): Charge
    {
        return (new Charge())->setCodigo($code)->setMonto($amount);
    }

    private static function prepayment(float $total, string $number = 'F001-21'): Prepayment
    {
        return (new Prepayment())->setTipo('02')->setNumero($number)->setTotal($total);
    }

    private static function free(float $value, string $code, float $quantity = 1): SaleDetail
    {
        return self::line(['valorGratuito' => $value, 'afectacionIgv' => $code, 'cantidad' => $quantity]);
    }

    /**
     * @param SaleDetail[] $lines
     */
    private static function invoice(array $lines): Invoice
    {
        $invoice = new Invoice();
        $invoice->setMoneda('PEN')->setItems($lines);

        return $invoice;
    }

    /**
     * @return SaleDetail[]
     */
    private static function randomLines(int $seed, int $count, string $source, bool $adjust = false, bool $isc = false): array
    {
        mt_srand($seed);
        $lines = [];
        for ($i = 0; $i < $count; $i++) {
            $lines[] = $line = self::line([
                $source => mt_rand(1, 30000) / 100,
                'cantidad' => [1, 2, 3, 0.75, 12][mt_rand(0, 4)],
                'afectacionIgv' => ['10', '10', '20', '30'][mt_rand(0, 3)],
            ]);
            if ($isc && $i % 4 > 0) {
                $line->setSistemaIsc('01')->setPorcentajeIsc([10, 17, 0.5, 40][mt_rand(0, 3)]);
            }
            if ($adjust && $i % 5 === 4) {
                $line->setCargos([self::factor('47', mt_rand(1, 60) / 100)]);
            }
            if ($adjust && $i % 3 > 0) {
                $line->setDescuentos([self::factor('00', mt_rand(1, 60) / 100)]);
            }
        }

        return $lines;
    }
}
