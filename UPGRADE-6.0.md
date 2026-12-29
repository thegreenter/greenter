# Actualizar a Greenter 6.0

> La versión 6.0 está en beta. Pruébala antes de usarla en producción e
> [informa de los errores](https://github.com/thegreenter/greenter/issues) que encuentres. La versión estable es la 5.5.

Esta guía explica qué cambiar en un proyecto que usa Greenter 5.x. Si empiezas un proyecto nuevo, no la necesitas: lee
[tu primera factura](packages/cpe/docs/primera-factura.md).

La mayor parte del trabajo es cambiar nombres. La forma de enviar los comprobantes con `See` y `Api` sigue igual.

1. [Pasos para actualizar](#pasos-para-actualizar)
2. [Qué revisar según lo que uses](#qué-revisar-según-lo-que-uses)
3. [Cambios para todos](#cambios-para-todos)
4. [Cambios según el comprobante](#cambios-según-el-comprobante)
5. [Cambios según el paquete](#cambios-según-el-paquete)
6. [Paquetes eliminados](#paquetes-eliminados)
7. [Paquetes nuevos](#paquetes-nuevos)
8. [Tablas de nombres de los modelos](#tablas-de-nombres-de-los-modelos)

## Pasos para actualizar

1. **Revisar los requisitos.** PHP `8.1` o superior y `twig/twig` `^3.31.1`. Greenter instala `greenter/gre-api` `^2.0` y
   `greenter/xmldsig` `^6.0`.
2. **Quitar los [paquetes eliminados](#paquetes-eliminados)** de `composer.json`: `greenter/validator`, `greenter/xcodes`,
   `greenter/htmltopdf` y `greenter/data`.
3. **Cambiar la versión** de los paquetes de Greenter que uses y ejecutar `composer update`:

   ```json
   {
      "require": {
         "greenter/lite": "^6.0"
      },
      "minimum-stability": "beta",
      "prefer-stable": true
   }
   ```

   Las dos últimas líneas solo hacen falta mientras la 6.0 esté en beta: sin ellas, Composer no instala los demás paquetes
   de Greenter en esa versión. Con `prefer-stable`, las otras dependencias siguen en su versión estable.
4. **Cambiar los nombres** de las [clases](#namespaces) y de los [campos de los modelos](#nombres-de-los-modelos).
   [PHPStan](https://phpstan.org/) encuentra los que falten desde el nivel 2, si conoce el tipo de la variable:

   ```bash
   vendor/bin/phpstan analyse --level 2 src
   ```

   ```
   Call to an undefined method Greenter\Model\Sale\Invoice::setTipoMoneda().
   ```

   No revisa las plantillas Twig propias: buscar en ellas los nombres antiguos.
5. **Revisar los demás cambios** que te afecten, en la tabla siguiente.
6. **Probar en SUNAT beta** un comprobante de cada tipo que emitas, antes de pasar a producción. SUNAT no tiene un entorno
   de pruebas para guías de remisión: generar su XML y revisarlo.

Casi todos los nombres eliminados no avisan en 5.x. Solo `See::getFactory()` y las propiedades públicas de `BaseSunat` emiten
un aviso `E_USER_DEPRECATED` en 5.5 (silenciado, visible con herramientas como `symfony/phpunit-bridge` o un
`set_error_handler`).

## Qué revisar según lo que uses

[Cambios para todos](#cambios-para-todos) afecta a cualquier proyecto. Además:

| Si tu proyecto… | Revisa |
|---|---|
| Emite facturas, boletas o notas | [Campos eliminados](#campos-eliminados) |
| Envía resúmenes diarios | [Porcentaje de IGV](#resumen-diario-porcentaje-de-igv) y [operaciones gratuitas](#resumen-diario-operaciones-gratuitas) |
| Emite guías de remisión | [Campos eliminados](#campos-eliminados), [contenedores](#guía-de-remisión-contenedores) y [errores de autenticación](#autenticación-del-api-gre) |
| Emite retenciones o percepciones | [Pago y cobro](#retención-y-percepción-pago-y-cobro) |
| Usa `See::getFactory()` o su propio firmador | [`greenter/lite`](#greenterlite) |
| Usa las clases de `Greenter\Ws` o su propio `SoapClient` | [`greenter/ws`](#greenterws) |
| Genera la representación impresa | [`greenter/report`](#greenterreport) y [`greenter/htmltopdf`](#greenterhtmltopdf) |
| Tiene plantillas Twig propias | [Nombres de los modelos](#nombres-de-los-modelos), [`greenter/xml`](#greenterxml) y, si las conviertes a PDF con Dompdf, [`greenter/htmltopdf`](#greenterhtmltopdf) |
| Valida los datos antes de enviar | [`greenter/validator`](#greentervalidator) |
| Valida el XML con los XSL de SUNAT | [`greenter/cpe-validator`](#greentercpe-validator) |
| Lee XML | [`greenter/xml-parser`](#greenterxml-parser) y [XML inválido](#xml-inválido) |
| Muestra los mensajes de error de `XmlErrorCodeProvider` | [`greenter/xcodes`](#greenterxcodes) |
| Extiende los modelos de Greenter | [Propiedades tipadas](#propiedades-tipadas-en-los-modelos) |

## Cambios para todos

### Namespaces

Cada paquete tiene su propio namespace. Actualizar los `use` según esta tabla (no hay alias de los nombres anteriores);
los modelos (`Greenter\Model\*`), `Greenter\See`, `Greenter\Api` y los paquetes `greenter/report`
(salvo `XmlUtils`) y `greenter/xml` no cambian.

| Paquete | Antes | Ahora |
|---|---|---|
| `greenter/core` | `Greenter\Validator\ErrorCodeProviderInterface` | `Greenter\Core\Validator\ErrorCodeProviderInterface` |
| `greenter/core` | `Greenter\Report\ReportInterface` | `Greenter\Core\Report\ReportInterface` |
| `greenter/cpe-validator` | `Greenter\Validator\Xml\*`, `Resolver\*`, `Entity\*`, `Parser\*` | `Greenter\CpeValidator\Xml\*`, `Resolver\*`, `Entity\*`, `Parser\*` |
| `greenter/xml-parser` | `Greenter\Xml\Parser\*Parser`, `Greenter\Xml\XmlReader` | `Greenter\XmlParser\*Parser`, `Greenter\XmlUtils\XPathReader` |
| `greenter/ws` | `Greenter\Zip\*` | `Greenter\Ws\Zip\*` |
| `greenter/ws` | `Greenter\Api\ApiFactory`, `GreSender`, `InMemoryStore` | `Greenter\Ws\Api\ApiFactory`, `GreSender`, `InMemoryStore` |
| `greenter/xml-utils` | `Greenter\Ws\Reader\XmlReader`, `Greenter\XmlParser\XmlReader` | `Greenter\XmlUtils\XPathReader` (ver [`greenter/xml-utils`](#greenterxml-utils)) |
| `greenter/xml-utils` | `Greenter\Ws\Reader\UblNs` | `Greenter\XmlUtils\UblNs` |
| `greenter/xml-utils` | `Greenter\Report\XmlUtils` | `Greenter\XmlUtils\SignatureDigestReader` |

_Antes_
```php
use Greenter\Validator\Xml\CpeValidator;
use Greenter\Xml\Parser\InvoiceParser;
```

_Ahora_
```php
use Greenter\CpeValidator\Xml\CpeValidator;
use Greenter\XmlParser\InvoiceParser;
```

### Nombres de los modelos

Las propiedades de los modelos de `greenter/core` toman nombres cortos y legibles, en español, según la descripción
de cada campo en las reglas de validación de SUNAT (comprobantes 26.08.2026 y guía de remisión 06.11.2026). No hay
alias de los nombres anteriores: cambian la propiedad, su getter y su setter (`mtoIGV` => `getIgv()`/`setIgv()`), el
nombre del parámetro del setter (para argumentos con nombre) y el atributo en las plantillas Twig propias
(`doc.mtoIGV` => `doc.igv`). Los XML y las representaciones impresas que se generan no cambian.

Criterios:

- Sin prefijos de tipo: `mto`, `imp`, `tip`, `rzn`, `des` y `nro` se quitan (`mtoImpVenta` => `total`,
  `rznSocial` => `razonSocial`); `fec` pasa a `fecha`.
- El mismo dato tiene el mismo nombre en todos los modelos (`igv`, `isc`, `baseIsc`, `razonSocial`, `moneda`, `items`).
- Un código lleva `cod` y su texto el nombre sin prefijo (`codMotivo` y `motivo`).
- Tipo y número de un documento: `tipo` y `numero` en los documentos referenciados (`Document`, `AdditionalDoc`,
  `Prepayment`); `tipoDoc` en los comprobantes y en las líneas que representan un comprobante (`BaseSale`,
  `SummaryDetail`, `VoidedDetail`, `RetentionDetail`, `PerceptionDetail`), con `numero` si el número va completo
  (serie-correlativo) o `serie` y `correlativo` si van por separado; `tipoDoc` y `numDoc` solo para el documento de
  identidad (catálogo 06: `Client`, `Driver`, `Transportist`).
- Ningún nombre anterior se reutiliza con otro significado. Por ejemplo, en `Summary` la fecha del resumen
  (`cbc:IssueDate`) se llamaba `fecResumen` y pasa a `fechaEmision`; la de los documentos (`cbc:ReferenceDate`) se
  llamaba `fecGeneracion` y pasa a `fechaDocumentos`.

_Antes_
```php
$invoice->setTipoMoneda('PEN')
    ->setCompany($company)
    ->setClient($client)
    ->setMtoOperGravadas(100)
    ->setMtoIGV(18)
    ->setMtoImpVenta(118)
    ->setDetails([$detail])
    ->setLegends([(new Legend())->setCode('1000')->setValue('SON CIENTO DIECIOCHO CON 00/100 SOLES')]);
```

_Ahora_
```php
$invoice->setMoneda('PEN')
    ->setEmisor($company)
    ->setCliente($client)
    ->setTotalGravadas(100)
    ->setIgv(18)
    ->setTotal(118)
    ->setItems([$detail])
    ->setLeyendas([(new Legend())->setCodigo('1000')->setValor('SON CIENTO DIECIOCHO CON 00/100 SOLES')]);
```

Los campos de `BaseSale` aplican a `Invoice` y `Note`, y los de `Voided` a `Reversion`. Los de los modelos que
leen los parsers de `greenter/xml-parser` cambian igual.

La lista completa está en las [tablas de nombres](#tablas-de-nombres-de-los-modelos).

#### Campos que pasan a un objeto

| Modelo | Antes | Ahora |
|---|---|---|
| `Note` | `tipDocAfectado`, `numDocfectado` | `docAfectado` (`Document`: `tipo`, `numero`) |
| `SummaryDetail` | `clienteTipo`, `clienteNro`, `clienteNombre` | `cliente` (`Client`: `tipoDoc`, `numDoc`, `razonSocial`) |
| `Vehicle` | `codEmisor`, `nroAutorizacion` | `autorizacion` (`Autorizacion`: `entidad`, `numero`) |

_Antes_
```php
$note->setTipDocAfectado('01')->setNumDocfectado('F001-111');

$detail->setClienteTipo('1')->setClienteNro('00000000')->setClienteNombre('CLIENTE');

$vehicle->setNroAutorizacion('2222')->setCodEmisor('000001');
```

_Ahora_
```php
$note->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-111'));

$detail->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000')->setRazonSocial('CLIENTE'));

$vehicle->setAutorizacion((new Autorizacion())->setNumero('2222')->setEntidad('000001'));
```

En el resumen diario, el adquirente se valida con las reglas del resumen (tipo de documento de hasta 1 carácter,
número de hasta 20 y razón social de 3 a 250, todos opcionales), no con las de `ClientLoader`. Sin adquirente,
`setCliente(null)`.

`NoteParser` (`greenter/xml-parser`) deja `docAfectado` en `null` si el XML no informa el tipo ni el número del
documento que se modifica.

### Fechas obligatorias

Si falta una fecha obligatoria, generar el XML lanza `Greenter\Exception\MissingDateException` (implementa
`GreenterException`). Antes se usaba la fecha actual sin avisar. Aplica a `fechaEmision` de todos los comprobantes,
`fechaDocumentos` del resumen y la baja, y a las fechas del documento relacionado, el pago o cobro y el tipo de cambio en
retención y percepción.

```php
$invoice->setFechaEmision(new DateTime()); // si se dependía de la fecha actual
```

`getName()` y `getXmlId()` de `Summary`, `Voided` y `Reversion` lanzan la misma excepción si falta `fechaEmision` (antes,
`TypeError`).

### Tipo de las fechas

Todas las fechas de los modelos son `DateTimeInterface` (aceptan `DateTime` y `DateTimeImmutable`).
Cambian `Shipment::getFechaTraslado()`, `Shipment::getFechaEntrega()`, `DetailAttribute::getFechaInicio()`,
`DetailAttribute::getHoraInicio()` y `DetailAttribute::getFechaFin()` (antes `getFecTraslado()`, `getFecEntregaBienes()`,
`getFecInicio()` y `getFecFin()`, ver [Nombres de los modelos](#nombres-de-los-modelos)), que antes declaraban `DateTime`: el código
que modifique la fecha devuelta (`modify()`, `setTime()`, etc.) debe usar el valor que retornan esos métodos,
ya que con `DateTimeImmutable` no se modifica el original.

### Propiedades tipadas en los modelos

Las propiedades de los modelos de `greenter/core` tienen tipo, el mismo que el parámetro de su setter
(los montos siguen siendo `float` y los catálogos `string`). La API de getters y setters no cambia.

Solo afecta a las subclases que redeclaran una propiedad `protected` (por ejemplo, de `BaseSale`, `Summary`,
`Voided`, `PaymentTerms` o de los resultados en `Model\Response`): deben declararla con el mismo tipo.

_Antes_
```php
class MiFactura extends Invoice
{
    protected $mtoImpVenta;
}
```

_Ahora_
```php
class MiFactura extends Invoice
{
    protected ?float $total = null;
}
```

### Contraseña de la Clave SOL

La contraseña se escapa al escribirla en la petición (antes, una con `&` o `<` generaba una petición inválida). Si la
escapabas a mano, pásala sin escapar:

_Antes_
```php
$see->setClaveSOL('20000000001', 'MODDATOS', 'abc&amp;123');
```

_Ahora_
```php
$see->setClaveSOL('20000000001', 'MODDATOS', 'abc&123');
```

### Verificación TLS

`SoapClient` verifica el certificado TLS del servidor por defecto (en 5.x solo con `SoapClient::createSecure()`).

Si el certificado del servidor no es de confianza (CA propia, proxy corporativo que intercepta TLS,
sistema sin certificados raíz actualizados), el envío falla. El resultado trae el error
`HTTP` - `Could not connect to host` (`SoapFault` con `faultcode` `HTTP`) y PHP emite los avisos:

```
SoapClient::__doRequest(): SSL operation failed with code 1. OpenSSL Error messages:
error:0A000086:SSL routines::certificate verify failed
SoapClient::__doRequest(): Failed to enable crypto
```

Para usar otro certificado de autoridad (CA):

```php
$client = SoapClient::createSecure('', ['cafile' => '/path/cacert.pem']);
$see = new See($client);
```

Si se envía un `stream_context` propio en los parámetros del cliente, se usa tal cual:

```php
$client = new SoapClient('', [
    'stream_context' => stream_context_create(['ssl' => [/* opciones */]]),
]);
```

### Errores

- Errores de negocio (rechazos de SUNAT, `SoapFault`, errores HTTP del API GRE): se informan en el
  resultado, `BaseResult::isSuccess()` y `BaseResult::getError()`.
- Errores técnicos o de uso (documento sin builder, XML inválido, respuesta con formato inesperado):
  excepciones que implementan `Greenter\Exception\GreenterException`.

```php
use Greenter\Exception\GreenterException;

try {
    $result = $see->send($invoice);
} catch (GreenterException $e) {
    // error técnico
}

if (!$result->isSuccess()) {
    // error de negocio
    echo $result->getError()->getCode(), ' ', $result->getError()->getMessage();
}
```

Si tu código compara códigos de error o captura excepciones, revisa estos casos:

| Caso | Antes | Ahora |
|---|---|---|
| API GRE: sin conexión con el servicio | Error `API` | Error `HTTP`, igual que en los servicios SOAP |
| API GRE: credenciales inválidas | `ApiException` | Error `0102`, ver [Autenticación del API GRE](#autenticación-del-api-gre) |
| Resumen o baja: la respuesta no incluye el ticket | Envío correcto, con el ticket vacío | Error en el resultado |
| `ConsultCdrService`: la respuesta no incluye el estado | Avisos de PHP y un resultado sin estado | `InvalidServiceResponseException` |
| Falta una fecha obligatoria | Se usaba la fecha actual | `MissingDateException`, ver [Fechas obligatorias](#fechas-obligatorias) |
| XML vacío o mal formado | Se ignoraba | Excepción, ver [XML inválido](#xml-inválido) |

## Cambios según el comprobante

### Solo formatos vigentes

Se eliminan los formatos que SUNAT ya no acepta: factura, boleta y notas en UBL 2.0 y la guía de remisión
anterior a 2022.

#### Campos eliminados

Se eliminan la versión del formato y los campos que solo usaban los formatos eliminados (sus getters y setters):

| Modelo | Campo eliminado | Usar |
|---|---|---|
| `BaseSale` (factura, boleta y notas) | `ublVersion` | (siempre UBL 2.1, quitar `setUblVersion()`) |
| `Invoice` | `sumDsctoGlobal`, `mtoDescuentos` | `otrosDescuentos`, `descuentos` (`Charge`) |
| `Invoice` | `mtoCargos` | `otrosCargos`, `cargos` (`Charge`) |
| `Invoice` | `guiaEmbebida` (y la clase `EmbededDespatch`) | `guias` (guía de remisión relacionada) |
| `SaleDetail` | `descuento` | `descuentos` (`Charge`) |
| `Detraction` | `valueRef` | - |
| `Despatch` | `version` | (siempre formato 2022, quitar `setVersion()`) |
| `Despatch` | `docBaja`, `relDoc` | `docsRelacionados` (`AdditionalDoc`) |
| `Shipment` | `numContenedor` | `contenedores` (`Contenedor`) |
| `Shipment` | `codPuerto` | `puerto` (`Puerto`) |
| `Shipment` | `indTransbordo` | `indicadores` |
| `Transportist` | `placa` | `Shipment::vehiculo` (`Vehicle`) |
| `Transportist` | `choferTipoDoc`, `choferDoc` | `Shipment::conductores` (`Driver`) |

La columna "Campo eliminado" usa los nombres de 5.x, y "Usar", los de 6.0.

### Resumen diario: porcentaje de IGV

Asigna `porcentajeIgv` en cada `SummaryDetail`, salvo en las líneas con `ivap`. El modelo no lo exige, pero sin él el XML
no incluye la tasa (`cbc:Percent`) y SUNAT rechaza el resumen con el error `2992`. No es un cambio de nombre: el campo
existe desde 5.5, y si actualizas desde una versión anterior tu código no lo asigna.

```php
$detail->setIgv(18)
    ->setPorcentajeIgv(18);
```

Asígnalo también cuando el IGV es 0 (ejm: boletas exoneradas), porque el tributo IGV se escribe igual. Debe ser una tasa
vigente en la fecha de emisión de la boleta; con otra, SUNAT responde el error `3504`.

### Resumen diario: operaciones gratuitas

SUNAT desactiva el código `05` (gratuitas consolidadas, catálogo 11) a partir del 2027-01-01. Se elimina `SummaryDetail::$mtoOperGratuitas`
(`totalGratuitas` con los nombres nuevos) y sus getter y setter: informar el monto por tipo de operación
(códigos `06` a `09`) en `gratuitas`. `SummaryParser` ignora el código `05` al leer un XML anterior.

_Antes_
```php
$detail->setMtoOperGratuitas(100);
```

_Ahora_
```php
$detail->setPorcentajeIgv(18)
    ->setGratuitas((new SummaryGratuitas())->setGravadas(100)->setIgv(18));
```

En la representación impresa, `summary.html.twig` muestra la suma de los montos de `gratuitas` y su IGV.

`totalGratuitas` de factura, boleta y notas (`BaseSale`) no cambia.

### Guía de remisión: contenedores

`Shipment::setContenedores()` solo acepta objetos `Contenedor`; con otro valor lanza `InvalidArgumentException`.
Antes, cada texto se escribía como precinto y su posición (desde 1) como número de contenedor.

_Antes_
```php
$shipment->setContenedores(['0000001']);
```

_Ahora_
```php
$shipment->setContenedores([
    (new Contenedor())->setNumero('MSKU1234567')->setPrecinto('0000001'),
]);
```

### Retención y percepción: pago y cobro

El XSD de SUNAT permite un solo `cac:Payment` por documento relacionado (`maxOccurs="1"`), por eso
`RetentionDetail::$pagos` y `PerceptionDetail::$cobros` (arrays de `Payment`) pasan a ser un solo `Payment`:

| Antes | Ahora |
|---|---|
| `RetentionDetail::setPagos(?array)` / `getPagos(): ?array` | `RetentionDetail::setPago(?Payment)` / `getPago(): ?Payment` |
| `PerceptionDetail::setCobros(?array)` / `getCobros(): ?array` | `PerceptionDetail::setCobro(?Payment)` / `getCobro(): ?Payment` |

_Antes_
```php
$detail->setPagos([$pago]);
$detail->getPagos()[0]->getImporte();
```

_Ahora_
```php
$detail->setPago($pago);
$detail->getPago()->getMonto();
```

Si una factura tiene varios pagos/cobros, agregar un documento relacionado (detalle) por cada uno, como ya exigía
el validador en 5.x (`Count(max: 1)`). Si `Payment::$numero` no se informa, el XML usa `1` en `cbc:ID`.
En plantillas Twig propias, `det.pagos`/`det.cobros` pasan a `det.pago`/`det.cobro`.

## Cambios según el paquete

### `greenter/lite`

#### `FeFactory` y `See::getFactory()`

Se eliminan. Para el último XML firmado usar `See::getLastXml()`; para construir, firmar y enviar
usar `DocumentProcessor`.

_Antes_
```php
$result = $see->send($invoice);
$xml = $see->getFactory()->getLastXml();
```

_Ahora_
```php
$result = $see->send($invoice);
$xml = $see->getLastXml();
```

#### `DocumentProcessor`

Recibe sus dependencias en el constructor y no guarda estado entre envíos, una misma instancia
se puede compartir (ejm: como servicio en un contenedor de dependencias).

```php
use Greenter\Factory\WsSenderResolver;
use Greenter\Factory\XmlBuilderResolver;
use Greenter\Processor\DocumentProcessor;
use Greenter\Processor\SignedXmlSigner;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SunatEndpoints;

$client = SoapClient::createSecure();
$client->setService(SunatEndpoints::FE_BETA);
$client->setCredentials('20000000001MODDATOS', 'moddatos');

$processor = new DocumentProcessor(
    new XmlBuilderResolver(['cache' => __DIR__.'/cache', 'autoescape' => 'html']),
    SignedXmlSigner::fromCertificate(file_get_contents('certificate.pem')),
    new WsSenderResolver($client)
);

$xml = $processor->getXmlSigned($invoice);
$result = $processor->sendXml(get_class($invoice), $invoice->getName(), $xml);
```

Desde 5.x también está disponible con la configuración de `See` o `Api`: `$see->getProcessor()`.

#### XML sin firmar

Para enviar el comprobante a un PSE que firma por su cuenta, `DocumentProcessor::build()` genera el XML
sin firmar con la misma configuración de `See` o `Api` (disponible desde 5.5.0):

```php
// Factura, boleta, notas, resúmenes, etc.
$xml = $see->getProcessor()->build($invoice);

// Guía de remisión
$xml = $api->getProcessor()->build($despatch);
```

`See::getLastXml()` y `getXmlSigned()` siguen devolviendo el XML firmado.

#### Firmador de `See` y `Api`

`See` y `Api` reciben el firmador como `Greenter\Processor\XmlSignerInterface` (antes `SignedXml`), así se
puede usar otro firmador (ejm: HSM o un servicio de firma) sin cambiar el resto de la configuración.

```php
See::__construct(?SoapClient $wsClient = null, ?XmlSignerInterface $signer = null);
Api::__construct(?array $endpoints = null, ?ApiFactory $factory = null, ?XmlSignerInterface $signer = null, ?TokenStoreInterface $tokenStore = null);
```

Sin firmador se usa `SignedXml` y se configura igual que antes con `setCertificate()`. Si se envía un
`SignedXml`, envolverlo en `SignedXmlSigner`:

_Antes_
```php
$signer = new SignedXml();
$signer->setCertificate($pem);
$see = new See($client, $signer);
```

_Ahora_
```php
$see = new See($client, SignedXmlSigner::fromCertificate($pem));
// o
$see = new See($client, new SignedXmlSigner($signer));
```

`See::setCertificate()` y `Api::setCertificate()` solo configuran el firmador por defecto: con un firmador
recibido en el constructor lanzan `Greenter\Processor\SignerNotConfigurableException` (el certificado se
configura en ese firmador).

#### Almacén del token del API GRE

`Api` recibe el almacén del token en el constructor (por defecto `InMemoryStore`, que solo dura la petición).
Con un almacén persistente el token se reutiliza entre peticiones hasta que vence:

```php
$api = new Api(null, null, null, new MyRedisTokenStore()); // implementa TokenStoreInterface
```

### `greenter/ws`

#### Autenticación del API GRE

`Api::send()`, `Api::sendXml()` y `Api::getStatus()` ya no lanzan `ApiException` cuando falla la obtención
del token: el error se informa en el resultado, igual que en los servicios SOAP. Un HTTP 401 se informa
con el código `0102` (usuario o contraseña incorrectos).

_Antes_
```php
try {
    $result = $api->send($despatch);
} catch (ApiException $e) {
    // credenciales inválidas
}
```

_Ahora_
```php
$result = $api->send($despatch);
if (!$result->isSuccess() && $result->getError()->getCode() === '0102') {
    // credenciales inválidas
}
```

#### `GreSender`

`GreSender` ya no extiende `BaseSunat` (sus métodos `setClient()`, `setCodeProvider()`, `setCompressor()`, etc.
no aplicaban al API REST). Recibe sus dependencias en el constructor:

```php
new GreSender(CpeApiInterface|Closure $api, ?CompressInterface $compressor = null, ?CdrZipReader $cdrReader = null);
```

Con un `Closure` el API se crea en el primer envío o consulta, y los errores de autenticación se informan en el resultado:

```php
$sender = new GreSender(fn () => $apiFactory->create($clientId, $secret, $user, $password));
```

`GreSender::status()` se renombra a `GreSender::getStatus()`, como en `ExtService`. Ambos implementan
`Greenter\Services\StatusServiceInterface`.

#### `greenter/gre-api` 2.0

`greenter/ws` requiere `greenter/gre-api` `^2.0`. Si solo usas `Api`, `ApiFactory` o `GreSender` no hay
cambios. Si usas directamente las clases de `Greenter\Sunat\GRE\` (por ejemplo, en pruebas o con tu propio
`CpeApiInterface`), revisa la [guía de migración de gre-api](https://github.com/thegreenter/gre-api/blob/main/UPGRADE-2.0.md).
Los cambios más comunes:

- Los modelos son clases `final` y su constructor ya no recibe un array: usar `fromArray()` con los nombres
  de campo del API (`CpeResponse::fromArray(['numTicket' => '...'])`, antes `new CpeResponse(['num_ticket' => '...'])`).
- Los parámetros de `AuthApiInterface::getToken()`, `CpeApiInterface::enviarCpe()` y `consultarEnvio()` son `string`
  (un valor vacío lanza `InvalidArgumentException`).
- `ApiException::setResponseObject()` se elimina: el objeto de error se pasa al constructor
  (`new ApiException($message, $code, responseObject: $error)`).
- `CpeResponse::getFecRecepcion()` devuelve `DateTimeImmutable`.

#### Propiedades públicas de `BaseSunat`

`compressor`, `decompressor` y `cdrReader` dejan de ser públicas (aplica a `BillSender`, `SummarySender`,
`ExtService` y `ConsultCdrService`).

_Antes_
```php
$sender->compressor = new MyCompressor();
```

_Ahora_
```php
$sender->setCompressor(new MyCompressor());
```

#### Constructor de `SoapClient`

Los parámetros del constructor tienen tipo: `__construct(?string $wsdl = '', array $parameters = [])`
(antes `__construct($wsdl = '', $parameters = [])`). Las subclases que sobrescriban el constructor deben
usar una firma compatible.

#### Constructores que recibían un `XmlReader`

`Greenter\Ws\Reader\XmlReader` ya no existe, así que estos constructores ya no lo reciben:

_Antes_
```php
$resolver = new XmlTypeResolver(new XmlReader());
$extractor = new XmlFilenameExtractor(new XmlReader());
$cdrReader = new DomCdrReader(new XmlReader());
```

_Ahora_
```php
$resolver = new XmlTypeResolver();       // opcional: un DocumentTypeDetector
$extractor = new XmlFilenameExtractor();
$cdrReader = new DomCdrReader();
```

### `greenter/xml`

- Factura, boleta y notas se generan siempre en UBL 2.1 y la guía de remisión en el formato 2022.
- Las plantillas vigentes toman su nombre básico. Solo afecta a quien carga las plantillas de `Templates/` por su
  nombre (ejm: con un `TwigBuilder` propio):

| Antes | Ahora |
|---|---|
| `invoice2.1.xml.twig` | `invoice.xml.twig` |
| `notacr2.1.xml.twig` | `notacr.xml.twig` |
| `notadb2.1.xml.twig` | `notadb.xml.twig` |
| `despatch2022.xml.twig` | `despatch.xml.twig` |
| `partials/customer2.1.xml.twig` | `partials/customer.xml.twig` |
| `invoice2.0.xml.twig`, `notacr2.0.xml.twig`, `notadb2.0.xml.twig`, `despatch.xml.twig` (guía anterior a 2022), `partials/embededDespatch.xml.twig` | (eliminadas) |

### `greenter/report`

#### Plantilla `invoice2.html.twig`

Se elimina; usar `invoice.html.twig` (la plantilla por defecto de factura, boleta y notas).

#### `XmlUtils`

`Greenter\Report\XmlUtils` se elimina: usar `SignatureDigestReader`, que lanza `InvalidXmlException` si el XML no
es válido (antes devolvía una cadena vacía) y la cadena vacía solo si el XML no está firmado:

_Antes_
```php
use Greenter\Report\XmlUtils;

$hash = (new XmlUtils())->getHashSign($xml);
$hash = (new XmlUtils())->getHashSignFromFile($filename);
$hash = (new XmlUtils())->getHashSignFromDoc($doc);
```

_Ahora_
```php
use Greenter\XmlUtils\SignatureDigestReader;

$hash = (new SignatureDigestReader())->fromString($xml);
$hash = (new SignatureDigestReader())->fromFile($filename);
$hash = (new SignatureDigestReader())->fromDocument($doc);
```

#### Detracción en facturas en otra moneda

`invoice.html.twig` muestra el monto de la detracción en soles, como en el XML (antes, con la moneda de la factura). En
`Detraction::$monto` va el importe en soles. Si tienes una plantilla propia copiada de esta, aplica el mismo cambio.

#### Catálogos

`greenter/report` requiere [`greenter/sunat-catalog`](https://github.com/thegreenter/sunat-catalog): el filtro Twig
`catalog` (`DocumentFilter`) toma las descripciones de los catálogos de SUNAT en lugar de una copia parcial. Busca
primero en los de los comprobantes electrónicos (Reglas de validación 26.08.2026) y luego en los de la guía de
remisión (Validaciones GRE 06.11.2026).

- Se mantienen las etiquetas de la representación impresa: "FACTURA", "BOLETA DE VENTA", "DNI", "RUC", "PÚBLICO",
  "PRIVADO", los símbolos y nombres de moneda (`02` y `021`), etc.
- Los códigos que antes salían vacíos ahora muestran la descripción de SUNAT. Por ejemplo, el tipo de documento de
  identidad `4` sale como "CARNET DE EXTRANJERÍA" y el `7` como "PASAPORTE"; en los catálogos 01, 06, 18 y 19 la
  descripción va en mayúsculas.
- Los catálogos 54 (detracciones) y 59 (medios de pago) usan el texto oficial de SUNAT. Cambian 4 descripciones del
  54 (`010`, `011`, `019` "Arrendamiento de bienes muebles" y `032`) y el guion del `101` del 59.
- **Corrección**: el motivo de traslado `19` (catálogo 20) sale como "Traslado de mercancía extranjera", su
  descripción en SUNAT desde el 14-11-2024 (antes "Traslado a zona primaria").
- `DocumentFilter` recibe en el constructor los `Greenter\SunatCatalog\Catalogs` en los que busca, en orden; por
  defecto, `new Catalogs(Source::Cpe)` y `new Catalogs(Source::Gre)`.

### `greenter/cpe-validator`

#### Actualizar los XSL

Se elimina `XsltFunctions::matches`. Los XSL deben ser los de
[thegreenter/sunat-xsl-reglas](https://github.com/thegreenter/sunat-xsl-reglas), que evalúan las expresiones
regulares con `preg_match`; `XslValidator` registra la función y configura el parámetro `motorRegex`.

En un XSL propio, reemplazar la función (el patrón lleva delimitadores):

_Antes_
```xml
<xsl:if test="php:function('Greenter\Validator\Xml\XsltFunctions::matches', '^(2.1)$', string($ublVesion)) = 1">
```

_Ahora_
```xml
<xsl:if test="php:function('preg_match', '~^(2.1)$~u', string($ublVesion)) = 1">
```

Si el XSL no existe, no compila o falla al ejecutarse (por ejemplo, porque aún llama a `XsltFunctions::matches`),
se lanza `Greenter\CpeValidator\Xml\XslException`. Antes la validación podía terminar **sin errores**.

### `greenter/xml-parser`

Los parsers leen solo los formatos vigentes, con los campos que genera `greenter/xml`: el XML generado desde el
modelo leído es igual al original.

| Parser | Lee | Ya no lee |
|---|---|---|
| `InvoiceParser` | Factura y boleta UBL 2.1 | UBL 2.0 |
| `NoteParser` | Notas de crédito y débito UBL 2.1 | UBL 2.0 |
| `DespatchParser` | Guía de remisión 2022, remitente y transportista (`cbc:CustomizationID` 2.0) | Guía anterior a 2022 (`cbc:CustomizationID` 1.0) |

- Un XML de una versión no soportada (o de otro tipo de comprobante) lanza `XmlParserException`, igual que un
  XML inválido. Antes se devolvía un modelo incompleto.
- Las fechas (`cbc:IssueDate` + `cbc:IssueTime`, vencimiento, cuotas) se leen en la hora de Perú (`America/Lima`),
  como las escribe `greenter/xml`, sin importar la zona horaria del servidor.
- Los campos se leen con su significado en UBL 2.1: por ejemplo, `cbc:AllowanceTotalAmount` es
  `otrosDescuentos` y `cbc:ChargeTotalAmount` es `otrosCargos` (en UBL 2.0 se leían como `sumDsctoGlobal` y
  `mtoOtrosTributos`); en la dirección, `cbc:CityName` es la provincia y `cbc:CountrySubentity` el departamento.
  Los campos que no existen en 2.1 se eliminan del modelo (ver [Campos eliminados](#campos-eliminados)).

Para leer XML UBL 2.0 o guías anteriores a 2022, seguir usando `greenter/xml-parser` `^5.5`.

#### Resumen, baja, retención y percepción

`SummaryParser`, `VoidedParser`, `RetentionParser` y `PerceptionParser` (formatos UBL 2.0 vigentes) también leen
todos los campos que genera `greenter/xml`. Cambios de comportamiento:

- Las fechas se leen en la hora de Perú, también en `ReceiptParser`. Antes, con el servidor en una zona horaria
  distinta (ejm: UTC), la fecha del resumen o de la baja podía cambiar de día, y con ella `getXmlId()` y `getName()`.
- Un XML de otro tipo de comprobante lanza `XmlParserException`.
- Retención y percepción: `cbc:CityName` es la provincia y `cbc:CountrySubentity` el departamento (estaban
  invertidos). Si un documento relacionado no tiene `sac:SUNATRetentionInformation` / `sac:SUNATPerceptionInformation`
  (ejm: una nota de crédito), `retenido`/`percibido`, `netoPagar`/`netoCobrar`, la fecha y el tipo de cambio
  quedan en `null` (antes 0 y la fecha actual). Sin pago/cobro, `getPago()`/`getCobro()` devuelven `null` (ver [Pago y cobro](#retención-y-percepción-pago-y-cobro)).
- Los textos ausentes en el XML (ejm: nombre comercial, observación) quedan en `null` (antes cadena vacía).

### XML inválido

El contenido que no es un XML válido (vacío o mal formado) ya no se ignora: se lanza una excepción que extiende
`Greenter\XmlUtils\InvalidXmlException` (un `InvalidArgumentException`).

| Paquete | Antes | Ahora |
|---|---|---|
| `greenter/xml-parser` | Aviso de PHP silenciado y un modelo vacío o un error posterior | `Greenter\XmlParser\XmlParserException` (`GreenterException`) |
| `greenter/ws` | `XmlReaderException` solo en `DomCdrReader` con XML vacío | `XmlReaderException` en `XmlTypeResolver`, `XmlFilenameExtractor` y `DomCdrReader` |
| `greenter/cpe-validator` | Aviso de PHP en `CpeValidator::validateFromXml()` y `XmlTypeResolver::getTypeFromXml()` | `InvalidXmlException` |

`XmlReaderException` ahora extiende `InvalidXmlException`, que extiende `InvalidArgumentException`: sigue siendo un
`LogicException` y un `GreenterException`.

## Paquetes eliminados

### `greenter/validator`

El paquete `greenter/validator` (`SymfonyValidator`) y `DocumentValidatorInterface` (`greenter/core`) se eliminan, junto
con la dependencia `symfony/validator`. Solo revisaba campos obligatorios y longitudes, con límites distintos a los de
SUNAT (ejm: razón social de hasta 100 caracteres). `See` y `Api` nunca lo usaron: el envío no cambia.

Para validar antes de enviar usar [`greenter/cpe-validator`](packages/cpe-validator/README.md), que aplica las reglas de
SUNAT al XML generado y devuelve los códigos de error de SUNAT en lugar de la ruta del campo en el modelo.

_Antes_
```php
$errors = (new SymfonyValidator())->validate($invoice);
```

_Ahora_
```php
$xml = $see->getXmlSigned($invoice);
$errors = $cpeValidator->validateFromXml($invoice->getName().'.xml', $xml);
```

### `greenter/xcodes`

El paquete `greenter/xcodes` (`XmlErrorCodeProvider`) se elimina. Su catálogo de códigos de error no se actualizaba
desde 2023 (1710 códigos); los códigos de retorno vigentes (2077, Reglas de validación 26.08.2026) están en el
paquete independiente [`greenter/sunat-catalog`](https://github.com/thegreenter/sunat-catalog).

`ErrorCodeProviderInterface` (`greenter/core`) no cambia y sigue siendo opcional:

- Sin proveedor, `See` y `ws` usan el mensaje que envía SUNAT (`faultstring` del SOAP Fault o la
  descripción del CDR).
- Para seguir completando los mensajes por código, implementar la interfaz con `greenter/sunat-catalog`
  (`composer require greenter/sunat-catalog`):

_Antes_ (5.x)
```php
use Greenter\Validator\XmlErrorCodeProvider;

$see->setCodeProvider(new XmlErrorCodeProvider());
```

_Ahora_
```php
use Greenter\Core\Validator\ErrorCodeProviderInterface;
use Greenter\SunatCatalog\ReturnCodes;

final class SunatErrorCodeProvider implements ErrorCodeProviderInterface
{
    private ReturnCodes $codes;

    public function __construct()
    {
        $this->codes = new ReturnCodes();
    }

    public function getAll(): ?array
    {
        return $this->codes->getMessages();
    }

    public function getValue(?string $code): ?string
    {
        return $this->codes->getMessage($code) ?? '';
    }
}

$see->setCodeProvider(new SunatErrorCodeProvider());
```

### `greenter/htmltopdf`

El paquete `greenter/htmltopdf` (`PdfReport`) se elimina, junto con la dependencia `mikehaertl/phpwkhtmltopdf` que
`greenter/greenter` instalaba siempre. `PdfReport` solo convertía el HTML de `greenter/report` con `wkhtmltopdf`, un
binario archivado y sin mantenimiento desde 2023.

`HtmlReport` sigue generando la representación impresa en HTML; convertirla a PDF queda a cargo de la aplicación, con
la librería que prefiera. Por ejemplo, con [Dompdf](https://github.com/dompdf/dompdf) (`composer require dompdf/dompdf`):

_Antes_
```php
use Greenter\HtmlToPdf\PdfReport;
use Greenter\Report\HtmlReport;

$report = new PdfReport(new HtmlReport());
$report->setBinPath('/usr/local/bin/wkhtmltopdf');
$pdf = $report->render($invoice, $params);
```

_Ahora_
```php
use Dompdf\Dompdf;
use Greenter\Report\HtmlReport;

$html = (new HtmlReport())->render($invoice, $params);

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->render();
$pdf = $dompdf->output();
```

Cada motor interpreta el CSS a su manera: revisar el PDF generado y, si hace falta, usar plantillas propias
(directorio de plantillas en el constructor de `HtmlReport` y `HtmlReport::setTemplate()`).

Dompdf no divide una celda de tabla entre páginas: si la plantilla propia es una copia de las de Greenter 5.x, todo el
contenido está dentro de una tabla y el PDF puede salir incompleto, sin ningún error. Reemplazar esa tabla exterior por
un `div`:

```html
<!-- Antes -->
<table width="100%"><tbody><tr><td style="padding:30px; !important">
    ...
</td></tr></tbody></table>

<!-- Ahora -->
<div style="padding:30px;font-size:12px;line-height:normal;text-align:left">
    ...
</div>
```

Lo mismo ocurre con las cuotas de la factura, dentro de la tabla de totales: moverlas a un bloque propio debajo de ella,
como en `invoice.html.twig`.

Para seguir usando `wkhtmltopdf`, requerir `mikehaertl/phpwkhtmltopdf` en el proyecto y hacer lo mismo que `PdfReport`:

```php
use mikehaertl\wkhtmlto\Pdf;

$pdf = new Pdf(['no-outline', 'binary' => '/usr/local/bin/wkhtmltopdf']);
$pdf->addPage((new HtmlReport())->render($invoice, $params));
$content = $pdf->toString();
```

### `greenter/data`

El paquete `greenter/data` (documentos de ejemplo usados por los tests) se elimina: los generadores pasan a
`tests/Fixtures` del monorepo (namespace `Tests\Fixtures\`) y no se distribuyen. Si se usaban en tests propios,
fijar `"greenter/data": "^5.5"` (requiere `greenter/core` 5.x) o copiar los generadores al proyecto.

## Paquetes nuevos

No hace falta usarlos para actualizar: `See` y `Api` (`greenter/lite`) siguen disponibles.

### `greenter/cpe`

[`Sunat`](packages/cpe) reemplaza a `See` y `Api` con una sola clase para todos los comprobantes. Elige el servicio según el
documento y devuelve siempre el mismo tipo de resultado:

_Con `greenter/lite`_
```php
$see = new See();
$see->setService(SunatEndpoints::FE_BETA);
$see->setCertificate($pem);
$see->setClaveSOL('20000000001', 'MODDATOS', 'moddatos');

$result = $see->send($invoice);
$xml = $see->getLastXml();
```

_Con `greenter/cpe`_
```php
$sunat = Sunat::beta(
    Certificate::fromPem($pem),
    new ClaveSol('20000000001', 'MODDATOS', 'moddatos'),
);

$result = $sunat->send($invoice);
$xml = $result->xml;
```

### `greenter/totals`

[`TotalsCalculator`](packages/totals) calcula los importes e impuestos de facturas, boletas y notas a partir del precio, la
cantidad y la afectación al IGV de cada línea.

### `greenter/xml-utils`

Nuevo paquete (solo requiere `ext-dom`) con las utilidades XML que antes estaban repetidas en `ws`, `xml-parser`,
`cpe-validator` y `report`. Lo requieren `greenter/ws`, `greenter/lite`, `greenter/xml-parser` y
`greenter/cpe-validator`.

| Clase | Reemplaza a |
|---|---|
| `XmlLoader` | `DOMDocument::loadXML()` con los errores silenciados (`@`) |
| `XPathReader` | `Greenter\Ws\Reader\XmlReader` y `Greenter\XmlParser\XmlReader` (eliminadas) |
| `DocumentTypeDetector` | La detección del tipo de comprobante de `Ws\Resolver\XmlTypeResolver` y `CpeValidator\Resolver\XmlTypeResolver` |
| `SignatureDigestReader` | `Greenter\Report\XmlUtils` (eliminada) |
| `UblNs` | `Greenter\Ws\Reader\UblNs` (eliminada) |

`XPathReader` recibe el documento en el constructor (`new XPathReader((new XmlLoader())->load($xml))`). Sin nodo
de contexto, las consultas relativas se evalúan desde el elemento raíz (`getValue('cbc:ID')`), y `getValue()`
devuelve `null` si no hay resultados (el tercer parámetro es el valor por defecto).

## Tablas de nombres de los modelos

Cambian la propiedad, su getter y su setter. Ver los [criterios](#nombres-de-los-modelos).

### Factura, boleta y notas

| Modelo | Antes | Ahora |
|---|---|---|
| `BaseSale` | `company` | `emisor` |
| `BaseSale` | `client` | `cliente` |
| `BaseSale` | `tipoMoneda` | `moneda` |
| `BaseSale` | `sumOtrosCargos` | `otrosCargos` |
| `BaseSale` | `mtoOperGravadas` | `totalGravadas` |
| `BaseSale` | `mtoOperInafectas` | `totalInafectas` |
| `BaseSale` | `mtoOperExoneradas` | `totalExoneradas` |
| `BaseSale` | `mtoOperExportacion` | `totalExportacion` |
| `BaseSale` | `mtoOperGratuitas` | `totalGratuitas` |
| `BaseSale` | `mtoIGVGratuitas` | `igvGratuitas` |
| `BaseSale` | `mtoIGV` | `igv` |
| `BaseSale` | `mtoBaseIvap` | `baseIvap` |
| `BaseSale` | `mtoIvap` | `ivap` |
| `BaseSale` | `mtoBaseIsc` | `baseIsc` |
| `BaseSale` | `mtoISC` | `isc` |
| `BaseSale` | `mtoBaseOth` | `baseOtros` |
| `BaseSale` | `mtoOtrosTributos` | `otrosTributos` |
| `BaseSale` | `mtoImpVenta` | `total` |
| `BaseSale` | `details` | `items` |
| `BaseSale` | `legends` | `leyendas` |
| `BaseSale` | `relDocs` | `docsRelacionados` |
| `BaseSale` | `compra` | `ordenCompra` |
| `Invoice` | `fecVencimiento` | `fechaVencimiento` |
| `Invoice` | `sumOtrosDescuentos` | `otrosDescuentos` |
| `Invoice` | `perception` | `percepcion` |
| `Invoice` | `seller` | `vendedor` |
| `Invoice` | `subTotal` | `precioVenta` |
| `Note` | `desMotivo` | `motivo` |
| `Note` | `perception` | `percepcion` |
| `Note` | `subTotal` | `precioVenta` |
| `SaleDetail` | `codProducto` | `codigo` |
| `SaleDetail` | `codProdSunat` | `codSunat` |
| `SaleDetail` | `codProdGS1` | `gtin` |
| `SaleDetail` | `mtoValorUnitario` | `valorUnitario` |
| `SaleDetail` | `mtoPrecioUnitario` | `precioUnitario` |
| `SaleDetail` | `mtoValorVenta` | `valorVenta` |
| `SaleDetail` | `mtoValorGratuito` | `valorGratuito` |
| `SaleDetail` | `mtoBaseIgv` | `baseIgv` |
| `SaleDetail` | `mtoBaseIsc` | `baseIsc` |
| `SaleDetail` | `mtoBaseOth` | `baseOtros` |
| `SaleDetail` | `tipAfeIgv` | `afectacionIgv` |
| `SaleDetail` | `tipSisIsc` | `sistemaIsc` |
| `SaleDetail` | `porcentajeOth` | `porcentajeOtros` |
| `SaleDetail` | `otroTributo` | `otrosTributos` |
| `Charge` | `codTipo` | `codigo` |
| `Charge` | `montoBase` | `base` |
| `Legend` | `code` | `codigo` |
| `Legend` | `value` | `valor` |
| `DetailAttribute` | `code` | `codigo` |
| `DetailAttribute` | `name` | `nombre` |
| `DetailAttribute` | `value` | `valor` |
| `DetailAttribute` | `fecInicio` | `fechaInicio` |
| `DetailAttribute` | `fecFin` | `fechaFin` |
| `Prepayment` | `tipoDocRel` | `tipo` |
| `Prepayment` | `nroDocRel` | `numero` |
| `Detraction` | `percent` | `porcentaje` |
| `Detraction` | `mount` | `monto` |
| `Detraction` | `ctaBanco` | `cuenta` |
| `Detraction` | `codMedioPago` | `medioPago` |
| `Detraction` | `codBienDetraccion` | `codBien` |
| `SalePerception` | `codReg` | `regimen` |
| `SalePerception` | `porcentaje` | `tasa` |
| `SalePerception` | `mtoBase` | `base` |
| `SalePerception` | `mto` | `monto` |
| `SalePerception` | `mtoTotal` | `total` |
| `Document` | `tipoDoc` | `tipo` |
| `Document` | `nroDoc` | `numero` |

### Emisor, cliente y dirección

| Modelo | Antes | Ahora |
|---|---|---|
| `Client` | `rznSocial` | `razonSocial` |
| `Client` | `telephone` | `telefono` |
| `Client` | `address` | `domicilio` |
| `Company` | `telephone` | `telefono` |
| `Company` | `address` | `domicilio` |
| `Address` | `ubigueo` | `ubigeo` |
| `Address` | `codigoPais` | `pais` |

### Resumen diario y comunicación de baja

| Modelo | Antes | Ahora |
|---|---|---|
| `Summary` | `fecGeneracion` | `fechaDocumentos` |
| `Summary` | `fecResumen` | `fechaEmision` |
| `Summary` | `company` | `emisor` |
| `Summary` | `details` | `items` |
| `SummaryDetail` | `serieNro` | `numero` |
| `SummaryDetail` | `docReferencia` | `docAfectado` |
| `SummaryDetail` | `estado` | `operacion` |
| `SummaryDetail` | `mtoOperGravadas` | `totalGravadas` |
| `SummaryDetail` | `mtoOperInafectas` | `totalInafectas` |
| `SummaryDetail` | `mtoOperExoneradas` | `totalExoneradas` |
| `SummaryDetail` | `mtoOperExportacion` | `totalExportacion` |
| `SummaryDetail` | `mtoOperGratuitas` | (eliminado, usar `gratuitas`) |
| `SummaryDetail` | `mtoOtrosCargos` | `otrosCargos` |
| `SummaryDetail` | `mtoIGV` | `igv` |
| `SummaryDetail` | `mtoIvap` | `ivap` |
| `SummaryDetail` | `mtoISC` | `isc` |
| `SummaryDetail` | `mtoOtrosTributos` | `otrosTributos` |
| `SummaryDetail` | `mtoIcbper` | `icbper` |
| `SummaryGratuitas` | `mtoGravadas` | `gravadas` |
| `SummaryGratuitas` | `mtoExoneradas` | `exoneradas` |
| `SummaryGratuitas` | `mtoInafectas` | `inafectas` |
| `SummaryGratuitas` | `mtoExportacion` | `exportacion` |
| `SummaryGratuitas` | `mtoIgv` | `igv` |
| `SummaryPerception` | `codReg` | `regimen` |
| `SummaryPerception` | `mtoBase` | `base` |
| `SummaryPerception` | `mto` | `monto` |
| `SummaryPerception` | `mtoTotal` | `total` |
| `Voided` | `fecGeneracion` | `fechaDocumentos` |
| `Voided` | `fecComunicacion` | `fechaEmision` |
| `Voided` | `company` | `emisor` |
| `Voided` | `details` | `items` |
| `VoidedDetail` | `desMotivoBaja` | `motivo` |

### Retención y percepción: nombres

| Modelo | Antes | Ahora |
|---|---|---|
| `Retention` | `company` | `emisor` |
| `Retention` | `impRetenido` | `totalRetenido` |
| `Retention` | `impPagado` | `totalPagado` |
| `Retention` | `details` | `items` |
| `RetentionDetail` | `numDoc` | `numero` |
| `RetentionDetail` | `impTotal` | `total` |
| `RetentionDetail` | `impRetenido` | `retenido` |
| `RetentionDetail` | `impPagar` | `netoPagar` |
| `Perception` | `company` | `emisor` |
| `Perception` | `proveedor` | `cliente` |
| `Perception` | `impPercibido` | `totalPercibido` |
| `Perception` | `impCobrado` | `totalCobrado` |
| `Perception` | `details` | `items` |
| `PerceptionDetail` | `numDoc` | `numero` |
| `PerceptionDetail` | `impTotal` | `total` |
| `PerceptionDetail` | `impPercibido` | `percibido` |
| `PerceptionDetail` | `impCobrar` | `netoCobrar` |
| `ExchangeRate` | `monedaRef` | `monedaOrigen` |
| `ExchangeRate` | `monedaObj` | `monedaDestino` |
| `Payment` | `importe` | `monto` |

### Guía de remisión: nombres

| Modelo | Antes | Ahora |
|---|---|---|
| `Despatch` | `company` | `emisor` |
| `Despatch` | `tercero` | `proveedor` |
| `Despatch` | `addDocs` | `docsRelacionados` |
| `Despatch` | `details` | `items` |
| `Shipment` | `codTraslado` | `codMotivo` |
| `Shipment` | `desTraslado` | `motivo` |
| `Shipment` | `modTraslado` | `modalidad` |
| `Shipment` | `fecTraslado` | `fechaTraslado` |
| `Shipment` | `fecEntregaBienes` | `fechaEntrega` |
| `Shipment` | `undPesoTotal` | `unidadPeso` |
| `Shipment` | `numBultos` | `bultos` |
| `Shipment` | `choferes` | `conductores` |
| `Shipment` | `autorizacion` | `autorizacionRemitente` |
| `Transportist` | `rznSocial` | `razonSocial` |
| `Transportist` | `nroMtc` | `registroMtc` |
| `Vehicle` | `nroCirculacion` | `tarjetaCirculacion` |
| `Autorizacion` | `codEmisor` | `entidad` |
| `Driver` | `nroDoc` | `numDoc` |
| `Location` | `ubigueo` | `ubigeo` |
| `AdditionalDoc` | `nro` | `numero` |
| `AdditionalDoc` | `emisor` | `rucEmisor` |
| `DespatchDetail` | `codProdSunat` | `codSunat` |
| `DespatchDetail` | `codProdGS1` | `gtin` |

### Clases

| Antes | Ahora |
|---|---|
| `Greenter\Model\Despatch\Direction` | `Greenter\Model\Despatch\Location` |
| `Greenter\Model\Retention\Exchange` | `Greenter\Model\Retention\ExchangeRate` |
