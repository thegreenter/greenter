# ![Greenter](https://greenter.dev/img/greenter-ico.png) Greenter
![CI](https://github.com/thegreenter/greenter/workflows/CI/badge.svg)
[![Codacy Badge](https://app.codacy.com/project/badge/Grade/ab05a05260fe452c9bfae8bf20e94d5d)](https://www.codacy.com/gh/thegreenter/greenter?utm_source=github.com&amp;utm_medium=referral&amp;utm_content=thegreenter/greenter&amp;utm_campaign=Badge_Grade)
[![Type Cover](https://shepherd.dev/github/thegreenter/greenter/coverage.svg)](https://shepherd.dev/github/thegreenter/greenter)
[![codecov](https://codecov.io/gh/thegreenter/greenter/branch/master/graph/badge.svg)](https://codecov.io/gh/thegreenter/greenter)
[![Project Stats](https://www.openhub.net/p/greenter/widgets/project_thin_badge.gif)](https://www.openhub.net/p/greenter)
[![FOSSA Status](https://app.fossa.io/api/projects/git%2Bgithub.com%2Fthegreenter%2Fgreenter.svg?type=shield)](https://app.fossa.io/projects/git%2Bgithub.com%2Fthegreenter%2Fgreenter?ref=badge_shield)   

Esta librería le permite implementar la **Facturación Electrónica** en Perú, desde los sistemas desarrollados por el 
contribuyente, el cual esta normado por SUNAT.   
Greenter realiza la mayoría de tareas del proceso, genera el XML según el estándar UBL, firma el XML con el certificado digital,
, realiza el envío del comprobante a los webservice de SUNAT y procesa el CDR (Comprobante de Recepción), además incluye otras 
herramientas de utilidad.

Puede ver una demostración en [@greenter/demo](https://github.com/thegreenter/demo).

[![Quality gate](https://sonarcloud.io/api/project_badges/quality_gate?project=thegreenter_greenter)](https://sonarcloud.io/dashboard?id=thegreenter_greenter)

## Requerimientos
- PHP `8.1` o superior
- Extensiones PHP: `soap`, `zlib`, `openssl`, `dom` y, para guías de remisión, `curl`.

## Inicio rápido

> La versión 6.0 está en **beta**. Para producción, usa la [versión 5.5](https://github.com/thegreenter/greenter/tree/5.x).

```bash
composer config minimum-stability beta
composer config prefer-stable true
composer require greenter/cpe:^6.0 greenter/totals:^6.0
```

Las dos primeras líneas permiten instalar la beta; las demás dependencias siguen en su versión estable.

```php
use Greenter\Cpe\{Certificate, ClaveSol, Sunat};
use Greenter\Totals\TotalsCalculator;

$sunat = Sunat::beta(
    Certificate::fromPem(file_get_contents('certificado.pem')),
    new ClaveSol('20000000001', 'MODDATOS', 'moddatos'),
);

$factura = (new TotalsCalculator())->calculate($factura); // completa los importes e impuestos
$result = $sunat->send($factura);                         // genera el XML, lo firma y lo envía
```

El ejemplo completo está en [tu primera factura](packages/cpe/docs/primera-factura.md). Si vienes de la versión 5, lee la
[guía de actualización](UPGRADE-6.0.md).

## Paquetes
| Paquete | Uso |
|---|---|
| [`greenter/cpe`](packages/cpe) | Generar, firmar, enviar y consultar comprobantes. Recomendado para proyectos nuevos |
| [`greenter/totals`](packages/totals) | Calcular los importes e impuestos de facturas, boletas y notas |
| [`greenter/lite`](packages/lite) | `See` y `Api`, las clases de las versiones anteriores |
| [`greenter/report`](packages/report) | Representación impresa en HTML |
| [`greenter/cpe-validator`](packages/cpe-validator) | Validar un XML con las reglas (XSL) de SUNAT |
| [`greenter/xml-parser`](packages/xml-parser) | Leer un XML y obtener su modelo |
| [`greenter/core`](packages/core), [`xml`](packages/xml), [`ws`](packages/ws), [`xml-utils`](packages/xml-utils) | Modelos, generación del XML, servicios de SUNAT y utilidades; los instalan los demás |

## Documentación
- Lee esta [guia](https://fe-primer.greenter.dev/) para conocer mas sobre facturación electrónica.
- Empieza con este [ejemplo basico con greenter](https://greenter.dev/starter/).
- Tienes dudas o necesitas ayuda puedes hacerlo desde [aqui](https://community.greenter.dev/).
- Puedes seguirnos en [Facebook](https://fb.me/thegreenter) para actualizaciones.

## Community
- [Telegram](https://t.me/+EZKfH3D1cDtlNDE5)

## API REST
Si trabajas con otro lenguaje de programación, puedes usar [Lycet](https://github.com/giansalex/lycet).

## License
[![FOSSA Status](https://app.fossa.io/api/projects/git%2Bgithub.com%2Fthegreenter%2Fgreenter.svg?type=large)](https://app.fossa.io/projects/git%2Bgithub.com%2Fthegreenter%2Fgreenter?ref=badge_large)
