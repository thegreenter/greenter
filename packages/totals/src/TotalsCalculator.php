<?php

declare(strict_types=1);

namespace Greenter\Totals;

use Greenter\Model\Sale\BaseSale;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;

/**
 * Completa los importes de una factura, boleta o nota.
 *
 * Cada línea necesita cantidad, afectación al IGV y uno de estos importes:
 * - `precioUnitario`: con IGV.
 * - `valorUnitario`: sin IGV.
 * - `valorGratuito`: valor referencial sin IGV, en las operaciones gratuitas.
 *
 * Opcionales: `porcentajeIgv` (por defecto 18, o 4 en IVAP) e `icbper`, el impuesto a las bolsas de toda la línea.
 *
 * ISC, según `sistemaIsc`: 01 con `porcentajeIsc`, 02 con `isc`, o 03 con `porcentajeIsc` y `baseIsc`.
 *
 * Otros tributos: `porcentajeOtros` u `otrosTributos`.
 *
 * Descuentos y cargos, con `factor` o `monto` (catálogo 53):
 * - En las líneas: 00 y 01, 47 y 48.
 * - En la factura o boleta: 02 y 03, 45, 46, 49 y 50. En las notas, solo `otrosCargos`.
 *
 * Anticipos de la factura o boleta: tipo, número y total, con IGV.
 *
 * Redondeo del importe total: `redondeo`, o `roundTo` para calcularlo.
 */
final class TotalsCalculator
{
    private const PRICE_DECIMALS = 10;

    /**
     * Monto en letras (catálogo 52).
     */
    private const WORDS_LEGEND = '1000';

    private const LINE_RESULTS = ['valorVenta', 'baseIgv', 'igv', 'totalImpuestos'];

    private const DOCUMENT_RESULTS = [
        'totalGravadas', 'totalInafectas', 'totalExoneradas', 'totalExportacion', 'totalGratuitas', 'igvGratuitas',
        'igv', 'baseIsc', 'isc', 'baseOtros', 'otrosTributos', 'baseIvap', 'ivap', 'icbper', 'totalImpuestos', 'valorVenta', 'precioVenta', 'otrosDescuentos', 'totalAnticipos',
        'total',
    ];

    /**
     * Redondeo máximo que admite SUNAT (3303).
     */
    private const MAX_ROUNDING = 1.0;

    /**
     * @param float $roundTo Redondea el importe total hacia abajo, ejm: 0.10 para pagos en efectivo. 0 para no redondear
     *
     * @throws TotalsException Si no está entre 0 y 1
     */
    public function __construct(private readonly float $roundTo = 0.0)
    {
        if ($roundTo < 0 || $roundTo > self::MAX_ROUNDING) {
            throw new TotalsException('roundTo debe estar entre 0 y 1 (ejm: 0.10).');
        }
    }

    /**
     * No modifica el documento recibido, devuelve una copia con los importes.
     *
     * Añade la leyenda 1000 (monto en letras) si no la tiene.
     *
     * La percepción, la detracción y las cuotas no se calculan: asignarlas después, a partir del total.
     *
     * @template T of Invoice|Note
     *
     * @param T $document
     *
     * @return T
     *
     * @throws TotalsException Si faltan datos, ya tiene importes calculados, o usa algo que SUNAT no admite
     */
    public function calculate(Invoice|Note $document): Invoice|Note
    {
        $this->assertEmpty($document, self::DOCUMENT_RESULTS, 'ya tiene %s: no se sobrescriben importes.');
        if ($document instanceof Invoice) {
            $this->assertEmpty($document, ['otrosCargos'], 'ya tiene %s: usar cargos.');
        }
        $items = $document->getItems() ?? [];
        if ($items === []) {
            throw new TotalsException('El documento no tiene líneas.');
        }

        $sums = new Totals();
        $groups = [];
        $lines = [];
        foreach (array_values($items) as $index => $item) {
            try {
                $lines[] = $this->calculateLine(clone $item, $sums, $groups, $document instanceof Note);
            } catch (TotalsException $e) {
                throw new TotalsException('Línea '.($index + 1).': '.$e->getMessage(), 0, $e);
            }
        }

        $this->assertSameTax($lines);

        $result = clone $document;
        if ($result instanceof Invoice) {
            GlobalAdjustments::apply($result, $sums);
            Prepayments::apply($result, $sums);
        } else {
            $sums->chargePayable($this->noteCharges($result));
        }
        if ($sums->payable() < 0) {
            throw new TotalsException('Los anticipos y descuentos superan el importe total.');
        }
        $sums->round($this->roundingOf($result, $sums->payable()));
        $sums->fill($result);
        $result->setItems($lines);
        $this->addWords($result);

        return $result;
    }

    private function roundingOf(Invoice|Note $document, float $payable): float
    {
        $rounding = round((float)$document->getRedondeo(), 2);
        if ($rounding === 0.0) {
            $cents = (int)round($payable * 100);
            $step = (int)round($this->roundTo * 100);

            // Un total menor al redondeo quedaría en cero.
            return $step > 0 && $cents > $step ? -($cents % $step) / 100 : 0.0;
        }
        if (abs($rounding) > self::MAX_ROUNDING || $payable + $rounding < 0) {
            throw new TotalsException('El redondeo debe ser de 1.00 como máximo, y no dejar un total negativo.');
        }

        return $rounding;
    }

    /**
     * Las notas no detallan sus cargos globales: SUNAT solo lee el total.
     */
    private function noteCharges(Note $note): float
    {
        $charges = round((float)$note->getOtrosCargos(), 2);
        if ($charges < 0) {
            throw new TotalsException('El documento tiene otrosCargos negativo.');
        }

        return $charges;
    }

    private function addWords(Invoice|Note $document): void
    {
        $legends = $document->getLeyendas() ?? [];
        foreach ($legends as $legend) {
            if ($legend->getCodigo() === self::WORDS_LEGEND) {
                return;
            }
        }

        $words = AmountInWords::format((float)$document->getTotal(), (string)$document->getMoneda());
        $document->setLeyendas([(new Legend())->setCodigo(self::WORDS_LEGEND)->setValor($words), ...array_values($legends)]);
    }

    /**
     * @param array<string, RoundingGroup> $groups
     */
    private function calculateLine(SaleDetail $line, Totals $sums, array &$groups, bool $isNote): SaleDetail
    {
        $this->assertEmpty($line, self::LINE_RESULTS, 'ya tiene %s: no se sobrescriben importes.');

        $quantity = (float)$line->getCantidad();
        if ($quantity <= 0) {
            throw new TotalsException('la cantidad debe ser mayor a cero.');
        }

        $code = (string)$line->getAfectacionIgv();
        $operation = Operation::fromCode($code, !empty($line->getValorGratuito()));
        $rate = $this->rateOf($line, $code);
        [$source, $amount] = $this->amountOf($line, $operation);
        $isc = Isc::fromLine($line, $operation);
        $others = OtherTaxes::fromLine($line, $operation);
        $adjustments = new LineAdjustments($line, $operation, $isNote);
        $total = round($amount * $quantity, 2);
        if ($total < 0.01) {
            throw new TotalsException("$source por la cantidad debe ser 0.01 o más.");
        }
        $total = $adjustments->adjust($total);

        // Lo que incluye el precio, por cada sol de valor de venta, y lo que no depende de él.
        $igvFactor = 1 + $rate / 100;
        $factor = $igvFactor * $isc->factor() + $others->rate();
        $fixed = $isc->fixed() * $igvFactor + $others->fixed();

        $group = $groups[$operation->name.$rate] ??= new RoundingGroup($rate);
        if ($source === 'precioUnitario') {
            $otherTaxes = $others->fromValue(max($total - $fixed, 0) / $factor);
            if ($total - $otherTaxes < 0.01) {
                throw new TotalsException('los otros tributos deben ser menores al importe de la línea.');
            }
            [$taxable, $tax] = $group->fromTotal(round($total - $otherTaxes, 2));
            $base = $isc->valueOf($taxable);
        } else {
            $base = $total;
            $otherTaxes = $others->fromValue($base);
            [$taxable, $tax] = $group->fromBase(round($base + $isc->fromValue($base), 2));
        }
        $iscAmount = round($taxable - $base, 2);
        $icbper = $this->icbperOf($line, $quantity);

        match ($source) {
            'precioUnitario' => $line->setValorUnitario(round(($amount - $fixed / $quantity) / $factor, self::PRICE_DECIMALS)),
            'valorUnitario' => $line->setPrecioUnitario(round($amount * $factor + $fixed / $quantity, self::PRICE_DECIMALS)),
            default => $line->setValorUnitario(0)->setPrecioUnitario(0),
        };
        $sums->add($operation, $rate, $base, $tax, $icbper);
        $isc->fill($line, $base, $iscAmount);
        $sums->addIsc((float)$line->getBaseIsc(), $iscAmount);
        $others->fill($line, $base, $otherTaxes);
        $sums->addOthers((float)$line->getBaseOtros(), $otherTaxes);
        $adjustments->apply($base, round($iscAmount + $tax + $otherTaxes, 2), $source === 'precioUnitario' ? $factor : 1, $sums);

        return $line
            ->setPorcentajeIgv($rate)
            ->setValorVenta($base)
            ->setBaseIgv($taxable)
            ->setIgv($tax)
            ->setTotalImpuestos(round($iscAmount + $tax + $otherTaxes + $icbper, 2));
    }

    private function rateOf(SaleDetail $line, string $code): float
    {
        $default = Operation::defaultRate($code);
        $rate = $line->getPorcentajeIgv() ?? $default;
        if ($default === 0.0 && $rate !== 0.0) {
            throw new TotalsException("la afectación $code no paga IGV, porcentajeIgv debe ser 0.");
        }
        if ($default > 0 && ($rate <= 0 || $rate >= 100)) {
            throw new TotalsException('porcentajeIgv debe ser mayor a 0 y menor a 100 (ejm: 18).');
        }

        return $rate;
    }

    /**
     * @return array{string, float} El importe indicado en la línea, y su nombre
     */
    private function amountOf(SaleDetail $line, Operation $operation): array
    {
        $amounts = array_filter([
            'precioUnitario' => $line->getPrecioUnitario(),
            'valorUnitario' => $line->getValorUnitario(),
            'valorGratuito' => $line->getValorGratuito(),
        ]);
        $expected = $operation === Operation::Gratuita ? ['valorGratuito'] : ['precioUnitario', 'valorUnitario'];
        $source = array_key_first($amounts);
        if (count($amounts) !== 1 || !in_array($source, $expected, true)) {
            throw new TotalsException('indicar solo '.implode(' o ', $expected).'.');
        }

        return [$source, $amounts[$source]];
    }

    /**
     * El modelo asigna un factorIcbper a todas las líneas: solo pagan las que indican icbper.
     */
    private function icbperOf(SaleDetail $line, float $quantity): float
    {
        if ($line->getIcbper() === null && $line->getFactorIcbper() !== (new SaleDetail())->getFactorIcbper()) {
            throw new TotalsException('tiene factorIcbper pero falta icbper, el impuesto de toda la línea.');
        }

        $icbper = (float)$line->getIcbper();
        $expected = round($quantity * (float)$line->getFactorIcbper(), 2);
        if ($icbper !== 0.0 && round($icbper, 2) !== $expected) {
            throw new TotalsException("icbper debe ser la cantidad por factorIcbper ($expected).");
        }

        return round($icbper, 2);
    }

    /**
     * SUNAT exige la misma tasa de IGV en todo el comprobante (3462), y no permite mezclar IVAP con otras
     * afectaciones, tampoco con las gratuitas (2644).
     *
     * @param SaleDetail[] $lines
     */
    private function assertSameTax(array $lines): void
    {
        $rates = $codes = [];
        foreach ($lines as $line) {
            $codes[] = (string)$line->getAfectacionIgv();
            if ($line->getPorcentajeIgv() > 0) {
                $rates[(string)$line->getPorcentajeIgv()] = true;
            }
        }
        if (in_array('17', $codes, true) && count(array_unique($codes)) > 1) {
            throw new TotalsException('Si una línea es de IVAP, todas deben tener la afectación 17.');
        }
        if (count($rates) > 1) {
            throw new TotalsException(
                'Todas las líneas gravadas deben tener el mismo porcentajeIgv: '.implode(', ', array_keys($rates)).'.'
            );
        }
    }

    /**
     * @param list<string> $fields
     */
    private function assertEmpty(BaseSale|SaleDetail $model, array $fields, string $message): void
    {
        foreach ($fields as $field) {
            $getter = 'get'.ucfirst($field);
            if (method_exists($model, $getter) && !empty($model->$getter())) {
                throw new TotalsException(($model instanceof BaseSale ? 'El documento ' : '').sprintf($message, $field));
            }
        }
    }
}
