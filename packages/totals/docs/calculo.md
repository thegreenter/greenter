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
    G --> J["Se resta el descuento global que baja el IGV"]
    J --> H["Total = valor de venta + impuestos − los demás descuentos"]
    H --> I["Se escribe el total en letras"]
```

## 1. Cada línea

Primero se multiplica el importe por la cantidad, se redondea a 2 decimales y se resta el descuento de la línea que baja el
IGV, si lo tiene. Lo que sigue depende del importe indicado:

| Importe indicado | Base (valor de venta) | IGV |
|---|---|---|
| **Precio unitario**, con IGV | Importe de la línea ÷ 1.18 | Importe de la línea − base |
| **Valor unitario**, sin IGV | Importe de la línea | Base × 18 % |
| **Valor gratuito**, sin IGV | Importe de la línea | Base × 18 %, si la afectación paga IGV |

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

El **ICBPER** (bolsas plásticas) es la cantidad × 0.50. No forma parte de la base ni del IGV: se suma a los impuestos de la
línea.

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

## 3. Los descuentos

Se indican como porcentaje o como monto. Lo que cambia es **en qué momento se restan**:

| Descuento | Código | Se resta de | Efecto |
|---|---|---|---|
| De línea, baja el IGV | 00 | El importe de la línea, antes de separar la base y el IGV | Bajan la base y el IGV de la línea |
| De línea, no baja el IGV | 01 | La base + IGV de la línea | Baja solo el total por pagar |
| Global, baja el IGV | 02 | La suma de bases gravadas (o de IVAP) | Bajan esa suma y su IGV; las líneas no cambian |
| Global, no baja el IGV | 03 | El total por pagar, ya con los otros descuentos | Baja solo el total por pagar |

Ejemplo con los cuatro: un producto gravado de S/ 1180.00 y uno exonerado de S/ 500.00.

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

En las notas solo se usa el descuento 00, y se incluye en el valor unitario porque SUNAT no lee ahí los descuentos.

## 4. Los totales

| Total | Cómo se obtiene |
|---|---|
| Gravadas, exoneradas, inafectas, exportación, IVAP y gratuitas | Suma de las bases de cada tipo, menos el descuento 02 en gravadas o IVAP |
| IGV | Suma del IGV de las líneas gravadas, menos el IGV del descuento 02 |
| IGV de gratuitas | Suma aparte, solo informativa |
| Total de impuestos | IGV + IVAP + ICBPER |
| Valor de venta | Suma de los totales anteriores por tipo, **sin las gratuitas** |
| Precio de venta | Valor de venta + total de impuestos |
| Importe total | Precio de venta − descuentos 01 y 03 |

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

Cargos, ISC, otros tributos, anticipos y redondeo del importe total. Si el comprobante los usa, el cálculo se
detiene con un error, para no emitir un total equivocado. La percepción, la detracción y las cuotas se asignan después, a
partir del importe total.
