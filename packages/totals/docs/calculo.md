# Cómo se calculan los totales

Explica, sin código, qué hace `TotalsCalculator` con los datos de un comprobante.

## Resumen

```mermaid
flowchart TD
    A["Cada línea: cantidad, afectación al IGV y un importe"] --> B{"¿Qué importe tiene?"}
    B -->|"Precio con IGV"| C["Se separa la base y el IGV del precio"]
    B -->|"Valor sin IGV"| D["Se suma el IGV al valor"]
    B -->|"Valor gratuito"| E["Se calcula el IGV, pero no se cobra"]
    C --> F["Se reparte el redondeo entre las líneas"]
    D --> F
    E --> F
    F --> G["Se suman las líneas por tipo de operación"]
    G --> J["Se aplican el descuento y el cargo globales que cambian el IGV"]
    J --> H["Total = valor de venta + impuestos − los demás descuentos + los demás cargos − anticipos ± redondeo"]
    H --> I["Se escribe el total en letras"]
```

## 1. Cada línea

Primero se multiplica el importe por la cantidad, se redondea a 2 decimales y se aplican el descuento y el
cargo de la línea que cambian el IGV, si los tiene. Lo que sigue depende del importe indicado:

| Importe indicado | Base (valor de venta) | IGV |
|---|---|---|
| **Precio unitario**, con IGV | Importe de la línea ÷ 1.18 | Importe de la línea − base |
| **Valor unitario**, sin IGV | Importe de la línea | Base × 18 % |
| **Valor gratuito**, sin IGV | Importe de la línea | Base × 18 %, si la afectación paga IGV |

Un comprobante con IVAP solo admite líneas con la afectación 17: SUNAT no permite mezclarla con otras.

Las fórmulas usan la tasa de 18 %; con otra, cambian el 1.18 y el 18 % (en IVAP, 1.04 y 4 %).

El otro importe unitario se obtiene del indicado (precio = valor × 1.18) y conserva hasta 10 decimales. En una operación
gratuita, el precio y el valor unitario son 0.

**La tasa depende de la afectación:**

| Afectación al IGV | Operación | Tasa |
|---|---|---|
| 10 | Gravada | 18 %, u otra indicada en las líneas |
| 11 a 16 | Gratuita que paga IGV | 18 %, u otra indicada en las líneas |
| 17 | IVAP (arroz pilado) | 4 % |
| 20 | Exonerada | 0 % |
| 30 | Inafecta | 0 % |
| 40 | Exportación | 0 % |
| 21, 31 a 37 | Gratuita que no paga IGV | 0 % |

El **ICBPER** (bolsas plásticas) es la cantidad × 0.50, y solo se cobra en las líneas que lo indican. No forma
parte de la base ni del IGV: se suma a los impuestos de la línea.

### Si la línea paga ISC

El IGV se calcula sobre el valor de venta **más el ISC**. El importe del ISC depende de su sistema:

| Sistema | ISC de la línea |
|---|---|
| 01, al valor | Valor de venta × tasa del ISC |
| 02, monto fijo | El monto fijo indicado para la línea |
| 03, precio de venta al público | Base indicada × tasa del ISC |

Si se indica el precio, ya incluye ambos impuestos: primero se separa el IGV y luego el ISC. Ejemplo con un producto de
S/ 649.00 e ISC de 10 % al valor:

| Paso | Cálculo | Resultado |
|---|---|---|
| Base del IGV | 649.00 ÷ 1.18 | 550.00 |
| IGV | 649.00 − 550.00 | 99.00 |
| Valor de venta | 550.00 ÷ 1.10 | 500.00 |
| ISC | 550.00 − 500.00 | 50.00 |

### Si la línea paga otros tributos

Son un porcentaje del valor de venta, o el importe indicado para la línea. No forman parte de la base del IGV: se suman a los
impuestos de la línea. Si se indica el precio, ya los incluye y se separan antes que el IGV.

El descuento global 02 y los anticipos no bajan el ISC ni los otros tributos.

## 2. El redondeo

Al redondear cada línea por separado se pierden o ganan fracciones de céntimo. En un comprobante con muchas líneas se
acumulan, los totales dejan de coincidir con las líneas, y SUNAT lo rechaza si la diferencia pasa de S/ 1.00.

Para evitarlo, se redondea **el acumulado** y cada línea recibe lo que falta para llegar a él. Ejemplo con tres líneas de
S/ 1.99, con IGV:

| Línea | Precio | Precio acumulado | Base acumulada (÷ 1.18) | Base de la línea | IGV de la línea |
|---|---|---|---|---|---|
| 1 | 1.99 | 1.99 | 1.69 | 1.69 | 0.30 |
| 2 | 1.99 | 3.98 | 3.37 | 3.37 − 1.69 = **1.68** | **0.31** |
| 3 | 1.99 | 5.97 | 5.06 | 5.06 − 3.37 = 1.69 | 0.30 |
| **Total** | **5.97** | | | **5.06** | **0.91** |

- Las líneas suman exactamente los totales, y el total es lo que paga el cliente.
- Dos líneas iguales pueden diferir en un céntimo, como la 2.
- Si la línea tiene valor sin IGV, su base no cambia: se acumula y reparte el IGV.
- El acumulado se lleva aparte para cada tipo de operación y tasa.
- La base de una línea nunca es 0, porque SUNAT la rechaza: el mínimo es 0.01 y las siguientes lo compensan.

## 3. Los descuentos y cargos

Se indican como porcentaje o como monto. Un cargo funciona igual que un descuento, pero suma. Lo que
cambia es **en qué momento se aplican**:

| Tipo | Descuento | Cargo | Se aplica a | Efecto |
|---|---|---|---|---|
| De línea, cambia el IGV | 00 | 47 | El importe de la línea, antes de separar la base y el IGV | Cambian la base y el IGV de la línea |
| De línea, no cambia el IGV | 01 | 48 | La base + IGV de la línea | Cambia solo el total por pagar |
| Global, cambia el IGV | 02 | 49 | La suma de bases gravadas (o de IVAP) | Cambian esa suma y su IGV; las líneas no cambian |
| Global, no cambia el IGV | 03 | 50, y 45 (FISE) | El total por pagar, ya con los tres tipos anteriores | Cambia solo el total por pagar |
| Recargo al consumo o propinas | | 46 | El valor de venta, sin IGV | Cambia solo el total por pagar |

Si hay un descuento y un cargo del mismo tipo, ambos se calculan sobre el mismo importe: el orden no importa.

Ejemplo con los cuatro descuentos: un producto gravado de S/ 1180.00 y uno exonerado de S/ 500.00.

| Paso | Cálculo | Resultado |
|---|---|---|
| Descuento 00 de 10 % en el gravado | 1180.00 − 118.00 | 1062.00: base 900.00 e IGV 162.00 |
| Descuento 01 de S/ 12.00 en el gravado | Se resta al final | |
| Descuento 02 de 5 % | 900.00 × 5 % = 45.00 | Gravadas 855.00 |
| IGV | 162.00 − 45.00 × 18 % | 153.90 |
| Valor de venta | 855.00 + 500.00 | 1355.00 |
| Precio de venta | 1355.00 + 153.90 | 1508.90 |
| Descuento 03 de S/ 20.00 | Se resta al final | |
| **Importe total** | 1508.90 − 12.00 − 20.00 | **1476.90** |

Ejemplo con recargo al consumo de 10 %: dos menús de S/ 59.00, con IGV.

| Paso | Cálculo | Resultado |
|---|---|---|
| Valor de venta | 118.00 ÷ 1.18 | 100.00 |
| IGV | 118.00 − 100.00 | 18.00 |
| Recargo al consumo | 100.00 × 10 % | 10.00 |
| **Importe total** | 118.00 + 10.00 | **128.00** |

SUNAT no lee los descuentos ni cargos de las notas. En ellas, el 00 y el 47 se incluyen en el valor unitario, y los demás
cargos se indican sumados en un solo importe.

## 4. Los anticipos

El comprobante final muestra la venta completa y resta lo que ya se pagó. El anticipo ya declaró su parte de IGV, así que el
comprobante final solo declara el resto.

Ejemplo: una venta gravada de S/ 2360.00, con un anticipo de S/ 1180.00.

| Paso | Cálculo | Resultado |
|---|---|---|
| Valor de venta, completo | 2360.00 ÷ 1.18 | 2000.00 |
| Precio de venta, completo | | 2360.00 |
| Base del anticipo | 1180.00 ÷ 1.18 | 1000.00 |
| IGV del anticipo | 1180.00 − 1000.00 | 180.00 |
| Gravadas, sin el anticipo | 2000.00 − 1000.00 | 1000.00 |
| IGV, sin el anticipo | 360.00 − 180.00 | 180.00 |
| **Importe total** | 2360.00 − 1180.00 | **1180.00** |

- Los descuentos y cargos globales se calculan antes de restar los anticipos.
- En exportación, SUNAT exige el total exportado completo: el anticipo solo baja el importe por pagar.
- Los anticipos no pueden superar las operaciones a las que corresponden.

## 5. Los totales

| Total | Cómo se obtiene |
|---|---|
| Gravadas, exoneradas, inafectas, exportación, IVAP y gratuitas | Suma de las bases de cada tipo, con el descuento 02 y el cargo 49 en gravadas o IVAP, y sin los anticipos (salvo exportación) |
| IGV | Suma del IGV de las líneas gravadas, con el IGV del descuento 02 y el cargo 49, y sin el de los anticipos |
| IGV de gratuitas | Suma aparte, solo informativa |
| ISC | Suma del ISC de las líneas |
| Otros tributos | Suma de los de las líneas |
| Total de impuestos | IGV + IVAP + ISC + otros tributos + ICBPER |
| Valor de venta | Suma de los tipos anteriores, **sin las gratuitas** y sin restar los anticipos |
| Precio de venta | Valor de venta + impuestos, sin restar los anticipos |
| Importe total | Precio de venta − descuentos 01 y 03 + cargos 45, 46, 48 y 50 − anticipos ± redondeo |

El redondeo es opcional. Se indica el importe, de S/ 1.00 como máximo, o el múltiplo al que se quiere bajar el total: con
S/ 0.10, un total de 10.07 queda en 10.00 y el redondeo es −0.07. No cambia los impuestos.

El importe total se escribe en letras en la leyenda `1000`, salvo que el comprobante ya la tenga.

## Ejemplo completo

| Línea | Cantidad | Importe indicado | Base | IGV | ICBPER |
|---|---|---|---|---|---|
| Producto gravado | 2 | Precio 118.00 | 200.00 | 36.00 | |
| Producto exonerado | 1 | Precio 50.00 | 50.00 | 0.00 | |
| Regalo (afectación 11) | 1 | Valor gratuito 10.00 | 10.00 | 1.80 | |
| Bolsa plástica | 3 | Precio 0.20 | 0.51 | 0.09 | 1.50 |

| Total | Cálculo | Importe |
|---|---|---|
| Gravadas | 200.00 + 0.51 | 200.51 |
| Exoneradas | | 50.00 |
| Gratuitas (no se cobran) | | 10.00 |
| IGV de gratuitas (no se cobra) | | 1.80 |
| IGV | 36.00 + 0.09 | 36.09 |
| ICBPER | 3 × 0.50 | 1.50 |
| Total de impuestos | 36.09 + 1.50 | 37.59 |
| Valor de venta | 200.51 + 50.00 | 250.51 |
| **Importe total** | 250.51 + 37.59 | **288.10** |

En letras: `SON DOSCIENTOS OCHENTA Y OCHO CON 10/100 SOLES`.

## Qué no se calcula

- La percepción, la detracción y las cuotas: se asignan después, a partir del importe total.
- El ISC y los otros tributos en operaciones gratuitas y de exportación, y el ISC en IVAP: el cálculo se detiene con un error.
