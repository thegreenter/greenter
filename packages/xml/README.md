# XML - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)
  
Generar XML que cumplen con el estándar UBL v2.1 y la guía de remisión 2022 para la elaboración de comprobantes electrónicos.

## Rendimiento

En producción, indicar un directorio para las plantillas compiladas. Sin caché se compilan en cada proceso, lo que toma
mucho más tiempo que generar el XML:

```php
$see->setCachePath('/ruta/cache'); // Greenter\See
$api->setBuilderOptions(['cache' => '/ruta/cache']); // Greenter\Api
new XmlGenerator('/ruta/cache'); // Greenter\Cpe\XmlGenerator
new InvoiceBuilder(['cache' => '/ruta/cache']);
```

- El directorio contiene código PHP que se ejecuta: solo la aplicación debe poder escribir en él, no usar uno compartido.
- Se puede conservar al actualizar Greenter, las plantillas que cambian se vuelven a compilar. Los archivos anteriores
  no se eliminan.

## Recursos
- [Documentación](https://greenter.dev/packages/xml/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
