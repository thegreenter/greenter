# WebServices - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)
    
Conexión con los webservices de SUNAT, para el envío de comprobantes electrónicos.

## Rendimiento

Abrir la conexión segura con SUNAT puede tardar más que la propia petición. `SoapClient` mantiene la conexión abierta entre
llamadas: al enviar varios comprobantes (lotes, colas), crea un solo cliente por credencial y reutilízalo.

```php
use Greenter\Ws\Services\{BillSender, SoapClient, SunatEndpoints};

$client = new SoapClient();
$client->setService(SunatEndpoints::FE_BETA);
$client->setCredentials('20000000001MODDATOS', 'moddatos');

$sender = new BillSender();
$sender->setClient($client);

foreach ($comprobantes as $nombre => $xml) { // XML firmados
    $result = $sender->send($nombre, $xml); // solo el primero abre la conexión
}
```

- Lo mismo aplica a `See` (`greenter/lite`) y `Sunat` (`greenter/cpe`): crea el objeto una vez, fuera del bucle.
- La conexión se conserva aunque SUNAT responda con un error, y si se cerró por inactividad se vuelve a abrir en la
  siguiente llamada.
- Cambiar a un servicio de otro servidor con `setService()` abre una nueva conexión.
- La conexión no pasa de un proceso a otro, ni de una petición web a la siguiente. Para muchos envíos, usa una cola con un
  proceso que siga en ejecución.

## Recursos
- [Documentación](https://greenter.dev/packages/ws/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
