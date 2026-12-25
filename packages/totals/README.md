# Totals - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)

Calcula los importes e impuestos de una factura, boleta o nota a partir de sus líneas.

## Instalación

```bash
composer require greenter/totals
```

## Uso

```php
use Greenter\Model\Sale\SaleDetail;
use Greenter\Totals\TotalsCalculator;

$factura->setItems([
    (new SaleDetail())
        ->setDescripcion('PRODUCTO 1')
        ->setUnidad('NIU')
        ->setCantidad(3)
        ->setAfectacionIgv('10')
        ->setPrecioUnitario(9.99),
]);

$factura = (new TotalsCalculator())->calculate($factura);

$factura->getTotal(); // 29.97
$factura->getLeyendas()[0]->getValor(); // SON VEINTINUEVE CON 97/100 SOLES
```

`calculate()` devuelve una copia, el documento original no cambia. Si faltan datos, ya hay importes calculados o el
documento usa algo que aún no se calcula, lanza `TotalsException`.

### Qué indicar en cada línea

Cantidad, afectación al IGV y **solo uno** de estos importes:

| Campo | Cuándo |
|---|---|
| `precioUnitario` | El precio incluye IGV. El total es exactamente lo que paga el cliente |
| `valorUnitario` | El precio no incluye IGV |
| `valorGratuito` | Operaciones gratuitas: valor referencial, sin IGV |

- **Otra tasa de IGV:** `setPorcentajeIgv(10.5)` en todas las líneas gravadas; SUNAT no permite mezclar tasas. Por
  defecto es 18, y 4 en IVAP.
- **Bolsas plásticas:** `setIcbper(1.50)`, el impuesto de toda la línea (cantidad por `factorIcbper`).
  Sin `icbper` no se cobra: `factorIcbper` no basta, porque todas las líneas tienen 0.50 por defecto.

### Monto en letras

`calculate()` añade la leyenda `1000` con el total en letras, según la moneda del documento. Si ya la tiene, no la cambia.
También se puede usar por separado:

```php
AmountInWords::format(118.5, 'PEN'); // SON CIENTO DIECIOCHO CON 50/100 SOLES
```

### Qué falta asignar

- **Percepción, detracción y cuotas:** asignarlas a la copia, a partir de su total.
- **Las demás leyendas:** dependen de la operación. En IVAP, SUNAT observa el comprobante si falta la `2007`.
- **Descuentos, cargos, ISC, otros tributos, anticipos y redondeo:** aún no se calculan.

## Cómo se calcula

[Explicación del cálculo](https://github.com/thegreenter/greenter/blob/master/packages/totals/docs/calculo.md), sin código:
diagrama, reglas por tipo de operación y un ejemplo completo.

## Redondeo

Las líneas siempre suman los totales del comprobante. Para lograrlo, el redondeo se reparte entre ellas, y dos líneas
iguales pueden diferir en un céntimo de base e IGV. Si cada línea se redondea por separado, el error se acumula y SUNAT
rechaza el comprobante cuando pasa de S/ 1.00: ocurre, por ejemplo, con 400 líneas de S/ 1.99.

## Recursos
- [Documentación](https://greenter.dev/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
