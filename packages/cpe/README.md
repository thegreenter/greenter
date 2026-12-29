# CPE - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)

Genera, firma y envía comprobantes electrónicos a SUNAT con una sola clase. Elige el XML, el servicio y el endpoint
según el documento, y devuelve siempre el mismo tipo de resultado.

¿Primera vez? Empieza por [tu primera factura](https://github.com/thegreenter/greenter/blob/master/packages/cpe/docs/primera-factura.md).

## Instalación

```bash
composer require greenter/cpe
```

Mientras la 6.0 esté en beta, ver [cómo instalarla](https://github.com/thegreenter/greenter#inicio-rápido).

## Uso

```php
use Greenter\Cpe\{Certificate, ClaveSol, Status, Sunat};

$sunat = Sunat::beta( // Sunat::production(...)
    Certificate::fromPem(file_get_contents('certificado.pem')),
    new ClaveSol('20000000001', 'MODDATOS', 'moddatos'),
);

$result = $sunat->send($invoice);

switch ($result->status) {
    case Status::Accepted: // guardar $result->xml y $result->cdrZip, revisar $result->observations
        break;
    case Status::Rejected: // rechazado por SUNAT: $result->error->message
        break;
    case Status::Pending:  // guardar (string)$result->ticket y consultarlo después
        break;
    case Status::Failed:   // no procesado: $result->error, reintentar si $result->error->retryable
        break;
}
```

Para una sola comprobación: `$result->isAccepted()`, `isRejected()`, `isPending()` o `isFailed()`.

El certificado también puede ser un archivo PFX o P12: `Certificate::fromPfx(file_get_contents('certificado.pfx'), 'clave')`.
OpenSSL 3 no abre los que usan un cifrado antiguo; el error indica cómo convertirlos a PEM.

| Documento | Respuesta de `send()` |
|---|---|
| Factura, boleta, notas, retención y percepción | Inmediata |
| Resumen diario, comunicación de baja y reversión | `Pending`, con un ticket |
| Guía de remisión | `Pending`, con un ticket. Requiere [otras credenciales](#guías-de-remisión) |

### Consultar un ticket

El ticket recuerda su servicio, por eso se puede guardar como texto y consultar desde otro proceso.

```php
$result = $sunat->status('fe:1700000000001');
```

En un comando o una cola, `TicketWaiter` consulta cada 3 segundos hasta obtener el resultado, o hasta un minuto:

```php
$waiter = new TicketWaiter($sunat); // también acepta timeout e interval, en segundos

if ($result->status === Status::Pending) {
    $result = $waiter->wait($result->ticket);
}
```

Si se agota el tiempo, el resultado sigue `Pending` (o es un error que se puede reintentar): consultarlo después. No
usarlo en una petición web, porque detiene el proceso.

### Recuperar el CDR

Si se perdió la respuesta de un envío (`$result->error->retryable` es `true`), `cdr()` indica si SUNAT lo registró:

```php
$result = $sunat->cdr($invoice); // o su nombre: '20123456789-01-F001-1'

if ($result->error?->type === ErrorType::NotFound) {
    $sunat->send($xmlGuardado); // no llegó a SUNAT
}
```

Con `Accepted` o `Rejected`, SUNAT ya lo registró y no hay que volver a enviarlo. Según el manual de SUNAT, la consulta
solo existe en producción y para facturas y sus notas (series que empiezan con `F`). Informa el resultado del envío:
un comprobante dado de baja después también es `Accepted`. Si SUNAT lo indica en lugar del CDR, el aviso está en
`$result->observations`, pero no usar esta consulta para saber si está de baja.

### Firmar ahora y enviar después

```php
$signed = $sunat->sign($invoice);
$signed->name; // 20123456789-01-F001-1
$signed->xml;
$signed->hash; // para la representación impresa

$sunat->send($signed);
$sunat->send($xmlGuardado); // también acepta el contenido de un XML firmado
```

Para reintentar, enviar `$result->xml`: es el mismo archivo, con la misma firma.

### XML sin firmar

```php
$xml = (new Greenter\Cpe\XmlGenerator())->build($invoice);
```

En producción, indicar un directorio para las plantillas compiladas: `new XmlGenerator('/ruta/cache')`, que también
es el tercer parámetro de `Sunat::beta()` y `Sunat::production()`.

### Enviar varios comprobantes

Crea `$sunat` una sola vez por emisor, fuera del bucle o al iniciar el proceso de la cola. Mantiene abierta la conexión con
SUNAT, y abrirla de nuevo en cada envío puede tardar más que la propia petición:

```php
foreach ($invoices as $invoice) {
    $result = $sunat->send($invoice); // solo el primero abre la conexión
}
```

### Tiempos de espera y CA propia

```php
$sunat = Sunat::production($certificate, $claveSol, connection: new Connection(
    timeout: 30,        // segundos de espera de la respuesta
    connectTimeout: 10, // segundos de espera para conectar
    caFile: '/ruta/cacert.pem',
));
```

Todos son opcionales. Sin valor se usa la configuración de PHP: `default_socket_timeout` (60 segundos) y las CA del
sistema, que `caFile` reemplaza. Si se agota la espera, el resultado es `Failed` con error `Connection`, o
`Service` si la respuesta llegó incompleta. En ambos casos el comprobante pudo haberse recibido.

### Guías de remisión

Solo hace falta si se envían guías, los demás comprobantes no usan estas credenciales. SUNAT recibe las guías por un
API REST, con un `client_id` y `client_secret` que se generan en SOL:

```php
$sunat = Sunat::production($certificate, $claveSol, gre: new GreCredentials('client_id', 'client_secret'));

$result = $sunat->send($despatch);                   // Pending
$result = $sunat->status((string)$result->ticket);   // gre:...
```

El token de acceso se guarda en memoria y se renueva al vencer, o si SUNAT lo rechaza. Para reutilizarlo entre
peticiones, indicar un almacén propio (`Greenter\Services\Api\TokenStoreInterface`) en el parámetro `tokens`.

SUNAT no tiene un API de pruebas para guías, por eso `Sunat::beta()` exige la url de un servicio compatible:
`new GreCredentials('client_id', 'client_secret', url: 'https://gre.example.com/v1')`.

### OSE

```php
$sunat = Sunat::ose($certificate, 'https://ose.example.com/billService', 'usuario', 'contraseña');
```

La url debe ser `https` (salvo en `localhost`), porque las credenciales van en el mensaje. El usuario se envía tal como
lo indica el OSE, sin agregar el RUC. Todos los comprobantes van a esa url, excepto las guías, que
se envían a SUNAT con `Sunat::production()`. `cdr()` no está disponible.

### Errores

Las respuestas de SUNAT, incluidos los rechazos y los errores de conexión, se informan en `Result`. Solo lanzan
excepciones (`Greenter\Exception\GreenterException`) los errores de configuración o de uso: un certificado inválido, un
documento sin serie, un XML sin firmar.

| `$result->error->type` | `retryable` | Qué hacer |
|---|---|---|
| `Connection` | Sí | El comprobante pudo haberse recibido: consultar con `cdr()` si aplica, o reintentar (ver abajo) |
| `Service` | Sí | Falla de SUNAT o respuesta incompleta: igual que `Connection` |
| `Credentials` | No | Revisar la Clave SOL (o las credenciales del OSE o de guías) y los permisos del usuario |
| `NotFound` | No | SUNAT no tiene el comprobante o el ticket consultado |
| `Request` | No | Corregir el comprobante o la consulta |

Al consultar un ticket, reintentar es volver a llamar a `status()` con el mismo ticket.

**Duplicados.** Tras un error `Connection` o `Service`, el comprobante puede estar registrado aunque no se haya recibido la
respuesta. Si al reenviarlo SUNAT responde que ya fue presentado (`0402`, `1033`, `2109`, `2223`, `2282`, `2323`,
`2324` o `2403`), el estado será `Failed` o `Rejected`, pero el envío original pudo ser aceptado: verificarlo con
`cdr()`, o en SUNAT si es una boleta o un resumen, antes de emitirlo con otro número.

## Probar tu aplicación

`FakeSunat` simula las respuestas de SUNAT, sin conexión ni certificado. El XML se genera y firma de verdad, pero no se
valida como en SUNAT.

```php
use Greenter\Cpe\ErrorType;
use Greenter\Cpe\Testing\FakeSunat;

$fake = new FakeSunat();
$ventas = new MiServicioDeVentas($fake->sunat); // un objeto Sunat, como en producción

$ventas->emitir($pedido); // aceptado por defecto
$fake->sent()[0]->name;   // 20123456789-01-F001-1

$fake->reject('2335', 'Documento alterado');  // respuesta de la siguiente operación
$fake->fail(ErrorType::Connection);           // y de la que sigue
$fake->accept('4252 - Observación');
```

SUNAT también puede rechazar sin CDR, con un error SOAP: pruébalo con `$fake->reject('2335', cdr: false)`. Al consultar
con `cdr()`, `$fake->acceptWithoutCdr()` simula un comprobante aceptado cuyo CDR no está en la respuesta.

Para un resumen, baja o guía, `send()` devuelve un ticket y la siguiente respuesta es la de su consulta:
`$fake->accept()->pending()->reject()` equivale a enviar, consultar en proceso y consultar rechazado. Si tu aplicación usa
`TicketWaiter`, pásale `$fake->waiter()`: no se detiene, y `$fake->waited()` indica cuántos segundos habría esperado.

## Calcular los totales

[`greenter/totals`](https://github.com/thegreenter/greenter/tree/master/packages/totals) completa los importes del
comprobante a partir del precio, la cantidad y la afectación al IGV. Es opcional.

## Recursos
- [Documentación](https://greenter.dev/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
