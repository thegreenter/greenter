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
 * Descuentos, con `factor` o `monto`: 00 y 01 en las líneas, 02 y 03 en la factura o boleta (catálogo 53).
 */
final class TotalsCalculator
{
    private const PRICE_DECIMALS = 10;

    /**
     * Monto en letras (catálogo 52).
     */
    private const WORDS_LEGEND = '1000';

    private const LINE_RESULTS = ['valorVenta', 'baseIgv', 'igv', 'totalImpuestos'];

    private const LINE_UNSUPPORTED = [
        'cargos', 'sistemaIsc', 'porcentajeIsc', 'baseIsc', 'isc', 'porcentajeOtros', 'baseOtros', 'otrosTributos',
    ];

    private const DOCUMENT_RESULTS = [
        'totalGravadas', 'totalInafectas', 'totalExoneradas', 'totalExportacion', 'totalGratuitas', 'igvGratuitas',
        'igv', 'baseIvap', 'ivap', 'icbper', 'totalImpuestos', 'valorVenta', 'precioVenta', 'otrosDescuentos', 'total',
    ];

    private const DOCUMENT_UNSUPPORTED = [
        'cargos', 'otrosCargos', 'anticipos', 'totalAnticipos',
        'baseIsc', 'isc', 'baseOtros', 'otrosTributos', 'redondeo',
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
            $this->applyGlobalDiscounts($result, $sums);
        }
        $sums->fill($result);
        $result->setItems($lines);
        $this->addWords($result);

        return $result;
    }

    private function applyGlobalDiscounts(Invoice $invoice, Totals $sums): void
    {
        $discounts = new Discounts($invoice->getDescuentos() ?? [], [Discounts::GLOBAL, Discounts::GLOBAL_AFTER_TAX]);

        if ($discounts->has(Discounts::GLOBAL)) {
            $base = $sums->taxableBase();
            if ($base === 0.0) {
                throw new TotalsException('el descuento 02 requiere líneas gravadas o de IVAP, usar 03.');
            }
            $amount = $discounts->amount(Discounts::GLOBAL, $base);
            $discounts->fill(Discounts::GLOBAL, $base, $amount);
            $sums->discountBase($amount);
        }

        $payable = $sums->payable();
        $amount = $discounts->amount(Discounts::GLOBAL_AFTER_TAX, $payable);
        $discounts->fill(Discounts::GLOBAL_AFTER_TAX, $payable, $amount);
        $sums->discountPayable($amount);

        $invoice->setDescuentos($discounts->all());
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
        $discounts = $this->discountsOf($line, $operation, $isNote);
        $total = round($amount * $quantity, 2);
        if ($total < 0.01) {
            throw new TotalsException("$source por la cantidad debe ser 0.01 o más.");
        }
        $total = round($total - $discounts->amount(Discounts::LINE, $total), 2);

        $group = $groups[$operation->name.$rate] ??= new RoundingGroup($rate);
        [$base, $tax] = $source === 'precioUnitario' ? $group->fromTotal($total) : $group->fromBase($total);
        $icbper = $this->icbperOf($line, $quantity);

        $factor = 1 + $rate / 100;
        match ($source) {
            'precioUnitario' => $line->setValorUnitario(round($amount / $factor, self::PRICE_DECIMALS)),
            'valorUnitario' => $line->setPrecioUnitario(round($amount * $factor, self::PRICE_DECIMALS)),
            default => $line->setValorUnitario(0)->setPrecioUnitario(0),
        };
        $sums->add($operation, $rate, $base, $tax, $icbper);
        if ($discounts->all() !== null) {
            $sums->discountPayable($this->applyDiscounts($line, $discounts, $base, $tax, $isNote));
        }

        return $line
            ->setPorcentajeIgv($rate)
            ->setValorVenta($base)
            ->setBaseIgv($base)
            ->setIgv($tax)
            ->setTotalImpuestos(round($tax + $icbper, 2));
    }

    private function discountsOf(SaleDetail $line, Operation $operation, bool $isNote): Discounts
    {
        $discounts = new Discounts($line->getDescuentos() ?? [], [Discounts::LINE, Discounts::LINE_AFTER_TAX]);
        if ($discounts->all() !== null && $operation === Operation::Gratuita) {
            throw new TotalsException('una operación gratuita no lleva descuentos.');
        }
        if ($isNote && $discounts->has(Discounts::LINE_AFTER_TAX)) {
            throw new TotalsException('SUNAT no admite el descuento 01 en las notas, usar 00.');
        }

        return $discounts;
    }

    /**
     * El precio unitario queda con los descuentos (3270), y el valor unitario sin ellos (3271).
     *
     * @return float Descuento que no baja el IGV
     */
    private function applyDiscounts(SaleDetail $line, Discounts $discounts, float $base, float $tax, bool $isNote): float
    {
        $quantity = (float)$line->getCantidad();
        $total = round($base + $tax, 2);
        $afterTax = $discounts->amount(Discounts::LINE_AFTER_TAX, $total);
        $line->setPrecioUnitario(round(($total - $afterTax) / $quantity, self::PRICE_DECIMALS));

        if ($isNote) {
            // SUNAT no lee los descuentos de las notas: el valor unitario ya debe tenerlo.
            $line->setValorUnitario(round($base / $quantity, self::PRICE_DECIMALS))->setDescuentos(null);

            return 0.0;
        }

        $gross = round((float)$line->getValorUnitario() * $quantity, 2);
        $discounts->fill(Discounts::LINE, $gross, max(round($gross - $base, 2), 0.0));
        $discounts->fill(Discounts::LINE_AFTER_TAX, $total, $afterTax);
        $line->setDescuentos($discounts->all());

        return $afterTax;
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
