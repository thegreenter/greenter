# CPE Validator

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)
  
Validador basado en las Reglas de Validación CPE - SUNAT.

Las reglas son los XSL de [thegreenter/sunat-xsl-reglas](https://github.com/thegreenter/sunat-xsl-reglas), que no
se incluyen en este paquete.

## Instalación

```bash
composer require greenter/cpe-validator
```

Requiere la extensión `xsl` de PHP.

## Uso

Indicar la ruta de la carpeta `validation` de los XSL. Se debe conservar la estructura de `sunat_archivos`, porque los
XSL cargan los catálogos con rutas relativas.

```php
use Greenter\CpeValidator\Entity\ErrorLevel;
use Greenter\CpeValidator\Parser\ErrorResultParser;
use Greenter\CpeValidator\Resolver\XmlTypeResolver;
use Greenter\CpeValidator\Resolver\XslPathResolver;
use Greenter\CpeValidator\Xml\CpeValidator;
use Greenter\CpeValidator\Xml\XslValidator;

$validator = new CpeValidator(
    new XmlTypeResolver(),
    new XslPathResolver('/ruta/sunat_archivos/sfs/VALI/commons/xsl/validation'),
    new XslValidator(new ErrorResultParser())
);

$errors = $validator->validateFromXml('20123456789-01-F001-1.xml', $xml);

foreach ($errors as $error) {
    $tipo = $error->getLevel() === ErrorLevel::EXCEPTION ? 'ERROR' : 'OBSERVACION';
    echo $tipo.' '.$error->getCode().' '.$error->getNodePath().' '.$error->getNodeValue().PHP_EOL;
}
```

Si el XSL no existe, no compila o falla al ejecutarse se lanza `XslException`.

### Ver todos los errores

Por defecto la validación se detiene en el primer error, como SUNAT; las observaciones no la detienen. Para obtener
todos los errores y observaciones:

```php
new XslValidator(new ErrorResultParser(), stopOnFirstError: false);
```

## Recursos
-  [Documentación](https://greenter.dev/)
-  [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
