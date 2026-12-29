# Totals - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)

Calcula los importes e impuestos de una factura, boleta o nota a partir de sus líneas.

## Instalación

```bash
composer require greenter/totals
```

Mientras la 6.0 esté en beta, ver [cómo instalarla](https://github.com/thegreenter/greenter#inicio-rápido).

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
documento usa algo que no se puede calcular, lanza `TotalsException`.

### Qué indicar en cada línea

Cantidad, afectación al IGV y **solo uno** de estos importes:

| Campo | Cuándo |
|---|---|
| `precioUnitario` | El precio incluye IGV, ISC y otros tributos, si los paga. El total es exactamente lo que paga el cliente |
| `valorUnitario` | El precio no incluye impuestos |
| `valorGratuito` | Operaciones gratuitas: valor referencial, sin IGV |

- **Otra tasa de IGV:** `setPorcentajeIgv(10.5)` en todas las líneas gravadas; SUNAT no permite mezclar tasas. Por
  defecto es 18, y 4 en IVAP.
- **IVAP:** todas las líneas deben tener la afectación `17`; SUNAT no permite mezclarla con otras.
- **Bolsas plásticas:** `setIcbper(1.50)`, el impuesto de toda la línea (cantidad por `factorIcbper`).
  Sin `icbper` no se cobra: `factorIcbper` no basta, porque todas las líneas tienen 0.50 por defecto.

### ISC

Según el sistema (catálogo 08), indicar en la línea `sistemaIsc` y:

| Sistema | Qué indicar | Ejemplo |
|---|---|---|
| `01` Al valor | `porcentajeIsc` | `->setSistemaIsc('01')->setPorcentajeIsc(10)` |
| `02` Monto fijo | `isc`: el monto fijo por la cantidad | `->setSistemaIsc('02')->setIsc(22.50)` |
| `03` Precio de venta al público | `porcentajeIsc` y `baseIsc`: la base de toda la línea | `->setSistemaIsc('03')->setPorcentajeIsc(30)->setBaseIsc(180)` |

- El calculador completa el resto, incluida la tasa equivalente que SUNAT exige en el monto fijo.
- El descuento global `02` y los anticipos no bajan el ISC, porque SUNAT exige que sus líneas sumen el total.
- Solo en operaciones gravadas, exoneradas o inafectas.

### Otros tributos

Indicar en la línea solo uno: `porcentajeOtros`, sobre el valor de venta, u `otrosTributos`, el importe de toda la línea.
No pagan IGV, y no se admiten en operaciones de exportación ni gratuitas.

### Descuentos y cargos

Con `factor` o `monto`, el calculador completa el resto:

```php
use Greenter\Model\Sale\Charge;

$linea->setDescuentos([(new Charge())->setCodigo('00')->setFactor(0.10)]); // 10 % en la línea
$factura->setDescuentos([(new Charge())->setCodigo('03')->setMonto(20)]);  // S/ 20 menos por pagar
$factura->setCargos([(new Charge())->setCodigo('46')->setFactor(0.10)]);   // recargo al consumo
```

| Dónde | Descuento | Cargo | ¿Cambia el IGV? | El monto se indica |
|---|---|---|---|---|
| Línea | `00` | `47` | Sí | Igual que el importe de la línea: con IGV si usa `precioUnitario` |
| Línea | `01` | `48` | No | Es lo que baja o sube el total |
| Factura o boleta | `02` | `49` | Sí, solo de las líneas gravadas o de IVAP | Sin IGV |
| Factura o boleta | `03` | `50` | No | Es lo que baja o sube el total |

- **Recargo al consumo o propinas:** cargo `46`. No paga IGV, y su factor se aplica al valor de venta, sin IGV.
- **FISE:** cargo `45`. Funciona como el `50`.
- El monto es de toda la línea, no de cada unidad.
- En la copia, `precioUnitario` ya incluye los descuentos y cargos de la línea y `valorUnitario` no, como exige SUNAT.

SUNAT no lee los descuentos ni cargos de las notas. En ellas:

- El `00` y el `47` se incluyen en el valor unitario. El `01` y el `48` no se admiten.
- Los demás cargos, como el recargo al consumo, se indican sumados: `$nota->setOtrosCargos(12.50)`.

### Anticipos

En la factura o boleta final, las líneas llevan el importe completo de la venta. De cada anticipo basta con su comprobante y
su total, con IGV:

```php
use Greenter\Model\Sale\Prepayment;

$factura->setAnticipos([
    (new Prepayment())->setTipo('02')->setNumero('F001-21')->setTotal(590), // 02: factura, 03: boleta
]);
```

- El descuento por anticipos que exige SUNAT (`04`, `05` o `06`) se genera solo.
- Si hay varios tipos de operación, indicar cuánto corresponde a cada uno, con IGV: descuento `04` (gravadas o IVAP),
  `05` (exoneradas) y `06` (inafectas o exportación), que juntos sumen el total de los anticipos.
- El comprobante del anticipo es una factura o boleta normal, con una línea por el importe recibido.

### Redondeo del importe total

Para cobrar en efectivo, el calculador puede redondear el total hacia abajo, a favor del cliente:

```php
$factura = (new TotalsCalculator(roundTo: 0.10))->calculate($factura); // 10.07 => 10.00, con redondeo -0.07
```

También se puede indicar el importe, positivo o negativo: `$factura->setRedondeo(-0.07)`. SUNAT admite hasta 1.00.

### Monto en letras

`calculate()` añade la leyenda `1000` con el total en letras, según la moneda del documento. Si ya la tiene, no la cambia.
También se puede usar por separado:

```php
AmountInWords::format(118.5, 'PEN'); // SON CIENTO DIECIOCHO CON 50/100 SOLES
```

### Qué falta asignar

- **Percepción, detracción y cuotas:** asignarlas a la copia, a partir de su total.
- **Las demás leyendas:** dependen de la operación. En IVAP, SUNAT observa el comprobante si falta la `2007`.

## Cómo se calcula

[Explicación del cálculo](https://github.com/thegreenter/greenter/blob/master/packages/totals/docs/calculo.md), sin código:
diagrama, reglas por tipo de operación y un ejemplo completo.

## Redondeo de las líneas

Las líneas siempre suman los totales del comprobante. Para lograrlo, el redondeo se reparte entre ellas, y dos líneas
iguales pueden diferir en un céntimo de base e IGV. Si cada línea se redondea por separado, el error se acumula y SUNAT
rechaza el comprobante cuando pasa de S/ 1.00: ocurre, por ejemplo, con 400 líneas de S/ 1.99.

## Recursos
- [Documentación](https://greenter.dev/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
