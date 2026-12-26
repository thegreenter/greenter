# HTML Report - Greenter
[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)  

Crear representación de comprobantes electrónicos en formato HTML.

## Rendimiento

De forma opcional, indicar un directorio para las plantillas compiladas. Sin caché se compilan en cada proceso, lo que
retrasa la primera representación:

```php
use Greenter\Report\HtmlReport;

$report = new HtmlReport('', ['cache' => '/ruta/cache']);
```

- El directorio contiene código PHP que se ejecuta: solo la aplicación debe poder escribir en él, no usar uno compartido.
- Vaciar el directorio al actualizar Greenter o modificar una plantilla propia, si no se seguirá usando la versión
  anterior.
- Para generar varios comprobantes en un mismo proceso, reutilizar la instancia de `HtmlReport`.

## Recursos
- [Documentación](https://greenter.dev/packages/report/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
