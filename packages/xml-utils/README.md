# XML Utils - Greenter

[![src greenter](https://greenter.dev/img/greenter_badge.svg)](https://github.com/thegreenter/greenter)

Utilidades para leer los XML (UBL) de los comprobantes electrónicos, compartidas por los paquetes de Greenter.
Solo requiere `ext-dom` y `ext-libxml`.

- `XmlLoader`: carga un XML (texto o archivo) sin acceso a red y lanza `InvalidXmlException` si no es válido.
- `XPathReader`: consultas XPath con los prefijos UBL (`cac`, `cbc`, `ext`, `ds`, `sac`) registrados.
- `DocumentTypeDetector`: tipo de comprobante SUNAT (`01`, `03`, `04`, `07`, `08`, `09`, `20`, `40`, `RC`, `RA`, `RR`).
- `SignatureDigestReader`: valor resumen (`DigestValue`) de la firma, usado en la representación impresa.
- `UblNs`: namespaces UBL.

```php
use Greenter\XmlUtils\DocumentTypeDetector;
use Greenter\XmlUtils\SignatureDigestReader;
use Greenter\XmlUtils\XmlLoader;
use Greenter\XmlUtils\XPathReader;

$doc = (new XmlLoader())->load($xml);

$type = (new DocumentTypeDetector())->detect($doc);       // '01'
$id = (new XPathReader($doc))->getValue('cbc:ID');         // 'F001-1'
$hash = (new SignatureDigestReader())->fromDocument($doc);
```

## Recursos
- [Documentación](https://greenter.dev/)
- [Reportar un error](https://github.com/thegreenter/greenter/issues) o enviar un [pull request](https://github.com/thegreenter/greenter/pulls) al [repositorio principal de greenter](https://github.com/thegreenter/greenter).
