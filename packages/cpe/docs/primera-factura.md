# Tu primera factura

Emite una factura en el entorno de pruebas de SUNAT. No necesitas RUC, Clave SOL ni certificado propios, y la factura no
tiene validez tributaria.

## 1. Instalar

Necesitas PHP 8.1 o superior, con las extensiones `soap`, `openssl`, `dom` y `zlib`.

```bash
composer require greenter/cpe
```

## 2. Crear un certificado de prueba

El entorno de pruebas acepta un certificado autofirmado:

```bash
openssl req -x509 -newkey rsa:2048 -nodes -days 365 -subj "/CN=PRUEBA" -keyout clave.pem -out certificado.pem
```

## 3. Emitir la factura

Guarda este código como `factura.php`, en la misma carpeta. Vende un producto de S/ 100 más IGV:

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Greenter\Cpe\{Certificate, ClaveSol, Status, Sunat};
use Greenter\Model\Client\Client;
use Greenter\Model\Company\{Address, Company};
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\{Invoice, Legend, SaleDetail};

// Conexión con el entorno de pruebas
$sunat = Sunat::beta(
    Certificate::fromPem(file_get_contents(__DIR__.'/clave.pem').file_get_contents(__DIR__.'/certificado.pem')),
    new ClaveSol('20123456789', 'MODDATOS', 'moddatos'),
);

// Quién vende
$emisor = (new Company())
    ->setRuc('20123456789')
    ->setRazonSocial('MI EMPRESA S.A.C.')
    ->setDomicilio((new Address())
        ->setUbigeo('150101')
        ->setDepartamento('LIMA')
        ->setProvincia('LIMA')
        ->setDistrito('LIMA')
        ->setDireccion('AV. LIMA 123')
        ->setCodLocal('0000')); // 0000: domicilio fiscal

// Quién compra
$cliente = (new Client())
    ->setTipoDoc('6') // 6: RUC
    ->setNumDoc('20000000001')
    ->setRazonSocial('MI CLIENTE S.A.C.');

// Qué se vende
$producto = (new SaleDetail())
    ->setCodigo('P001')
    ->setDescripcion('PRODUCTO 1')
    ->setUnidad('NIU') // NIU: unidad
    ->setCantidad(1)
    ->setValorUnitario(100)  // sin IGV
    ->setPrecioUnitario(118) // con IGV
    ->setValorVenta(100)
    ->setAfectacionIgv('10') // 10: gravado
    ->setBaseIgv(100)
    ->setPorcentajeIgv(18)
    ->setIgv(18)
    ->setTotalImpuestos(18);

$factura = (new Invoice())
    ->setTipoOperacion('0101') // 0101: venta interna
    ->setTipoDoc('01') // 01: factura
    ->setSerie('F001')
    ->setCorrelativo('1')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($emisor)
    ->setCliente($cliente)
    ->setItems([$producto])
    ->setTotalGravadas(100)
    ->setIgv(18)
    ->setTotalImpuestos(18)
    ->setValorVenta(100)
    ->setPrecioVenta(118)
    ->setTotal(118)
    ->setLeyendas([
        (new Legend())->setCodigo('1000')->setValor('SON CIENTO DIECIOCHO CON 00/100 SOLES'),
    ]);

$result = $sunat->send($factura);

// Guardar el XML siempre: es el comprobante, y sirve para reintentar el envío
file_put_contents(__DIR__.'/factura.xml', $result->xml);

if ($result->status === Status::Accepted) {
    file_put_contents(__DIR__.'/cdr.zip', $result->cdrZip); // constancia de SUNAT
    echo 'Aceptada: ', $result->cdr->getDescription(), PHP_EOL;
} else {
    echo $result->status->name, ' ', $result->error->code, ': ', $result->error->message, PHP_EOL;
}
```

```bash
php factura.php
```

Verás `Aceptada: La Factura numero F001-1, ha sido aceptada`, y en la carpeta quedarán `factura.xml` y `cdr.zip`.

## Si algo falla

- **`Failed HTTP`:** no hubo respuesta de SUNAT. Revisa tu conexión y vuelve a intentarlo; el entorno de pruebas a veces
  no está disponible.
- **`Rejected`:** SUNAT encontró un error en los datos. El mensaje indica cuál; lo más común es un total que no coincide
  con la suma de los productos.

## Pasar a producción

1. Usa el RUC de tu empresa y su certificado digital. Si es un `.pfx`, cárgalo con `Certificate::fromPfx($pfx, $clave)`.
2. Crea en SUNAT Operaciones en Línea (SOL) un usuario secundario con permiso para enviar comprobantes, y úsalo en
   `ClaveSol`.
3. Cambia `Sunat::beta()` por `Sunat::production()`. Desde ese momento, cada factura aceptada tiene validez tributaria.

## Siguientes pasos

El [README](../README.md) explica los demás comprobantes, los errores y reintentos, y cómo probar tu aplicación sin
conectarte a SUNAT.
