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
    G --> H["Total = valor de venta + impuestos"]
    H --> I["Se escribe el total en letras"]
```

## 1. Cada línea

Primero se multiplica el importe por la cantidad y se redondea a 2 decimales. Lo que sigue depende del importe indicado:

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

## 3. Los totales

| Total | Cómo se obtiene |
|---|---|
| Gravadas, exoneradas, inafectas, exportación, IVAP y gratuitas | Suma de las bases de cada tipo |
| IGV | Suma del IGV de las líneas gravadas |
| IGV de gratuitas | Suma aparte, solo informativa |
| Total de impuestos | IGV + IVAP + ICBPER |
| Valor de venta | Suma de todas las bases, **sin las gratuitas** |
| Precio de venta e importe total | Valor de venta + total de impuestos |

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

Descuentos, cargos, ISC, otros tributos, anticipos y redondeo del importe total. Si el comprobante los usa, el cálculo se
detiene con un error, para no emitir un total equivocado. La percepción, la detracción y las cuotas se asignan después, a
partir del importe total.
