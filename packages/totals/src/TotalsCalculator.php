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
 * Descuentos y cargos, con `factor` o `monto` (catálogo 53):
 * - En las líneas: 00 y 01, 47 y 48.
 * - En la factura o boleta: 02 y 03, 45, 46, 49 y 50. En las notas, solo `otrosCargos`.
 *
 * Anticipos de la factura o boleta: tipo, número y total, con IGV.
 */
final class TotalsCalculator
{
    private const PRICE_DECIMALS = 10;

    /**
     * Monto en letras (catálogo 52).
     */
    private const WORDS_LEGEND = '1000';

    private const LINE_RESULTS = ['valorVenta', 'baseIgv', 'igv', 'totalImpuestos'];

    private const LINE_UNSUPPORTED = ['porcentajeOtros', 'baseOtros', 'otrosTributos'];

    private const DOCUMENT_RESULTS = [
        'totalGravadas', 'totalInafectas', 'totalExoneradas', 'totalExportacion', 'totalGratuitas', 'igvGratuitas',
        'igv', 'baseIsc', 'isc', 'baseIvap', 'ivap', 'icbper', 'totalImpuestos', 'valorVenta', 'precioVenta', 'otrosDescuentos', 'totalAnticipos',
        'total',
    ];

    private const DOCUMENT_UNSUPPORTED = [
        'baseOtros', 'otrosTributos', 'redondeo',
    ];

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
     * @throws TotalsException Si faltan datos, ya tiene importes calculados, o usa algo que aún no se calcula
     */
    public function calculate(Invoice|Note $document): Invoice|Note
    {
        $this->assertEmpty($document, self::DOCUMENT_RESULTS, 'ya tiene %s: no se sobrescriben importes.');
        if ($document instanceof Invoice) {
            $this->assertEmpty($document, ['otrosCargos'], 'ya tiene %s: usar cargos.');
        }
        $this->assertEmpty($document, self::DOCUMENT_UNSUPPORTED, 'usa %s, que aún no se calcula.');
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

        $this->assertSameRate($lines);

        $result = clone $document;
        if ($result instanceof Invoice) {
            GlobalAdjustments::apply($result, $sums);
            Prepayments::apply($result, $sums);
        } else {
            $sums->chargePayable($this->noteCharges($result));
        }
        $sums->fill($result);
        $result->setItems($lines);
        $this->addWords($result);

        return $result;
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
        $this->assertEmpty($line, self::LINE_UNSUPPORTED, 'usa %s, que aún no se calcula.');

        $quantity = (float)$line->getCantidad();
        if ($quantity <= 0) {
            throw new TotalsException('la cantidad debe ser mayor a cero.');
        }

        $code = (string)$line->getAfectacionIgv();
        $operation = Operation::fromCode($code, !empty($line->getValorGratuito()));
        $rate = $this->rateOf($line, $code);
        [$source, $amount] = $this->amountOf($line, $operation);
        $isc = Isc::fromLine($line, $operation);
        $adjustments = new LineAdjustments($line, $operation, $isNote);
        $total = round($amount * $quantity, 2);
        if ($total < 0.01) {
            throw new TotalsException("$source por la cantidad debe ser 0.01 o más.");
        }
        $total = $adjustments->adjust($total);

        $group = $groups[$operation->name.$rate] ??= new RoundingGroup($rate);
        if ($source === 'precioUnitario') {
            [$taxable, $tax] = $group->fromTotal($total);
            $base = $isc->valueOf($taxable);
        } else {
            $base = $total;
            [$taxable, $tax] = $group->fromBase(round($base + $isc->fromValue($base), 2));
        }
        $iscAmount = round($taxable - $base, 2);
        $icbper = $this->icbperOf($line, $quantity);

        $igvFactor = 1 + $rate / 100;
        $factor = $igvFactor * $isc->factor();
        $unitIsc = $isc->fixed() / $quantity;
        match ($source) {
            'precioUnitario' => $line->setValorUnitario(round($amount / $factor - $unitIsc, self::PRICE_DECIMALS)),
            'valorUnitario' => $line->setPrecioUnitario(round($amount * $factor + $unitIsc * $igvFactor, self::PRICE_DECIMALS)),
            default => $line->setValorUnitario(0)->setPrecioUnitario(0),
        };
        $sums->add($operation, $rate, $base, $tax, $icbper);
        $isc->fill($line, $base, $iscAmount);
        $sums->addIsc((float)$line->getBaseIsc(), $iscAmount);
        $adjustments->apply($base, round($iscAmount + $tax, 2), $source === 'precioUnitario' ? $factor : 1, $sums);

        return $line
            ->setPorcentajeIgv($rate)
            ->setValorVenta($base)
            ->setBaseIgv($taxable)
            ->setIgv($tax)
            ->setTotalImpuestos(round($iscAmount + $tax + $icbper, 2));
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
     * SUNAT exige la misma tasa de IGV en todo el comprobante (3462).
     *
     * @param SaleDetail[] $lines
     */
    private function assertSameRate(array $lines): void
    {
        $rates = [];
        foreach ($lines as $line) {
            if (Operation::paysIgv((string)$line->getAfectacionIgv())) {
                $rates[(string)$line->getPorcentajeIgv()] = true;
            }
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
