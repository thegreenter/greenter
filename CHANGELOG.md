# Changelog

Los cambios notables de cada lanzamiento serán documentados en este archivo.

## Unreleased

- `greenter/report`: `invoice.html.twig` muestra el monto de la detracción en soles (antes, con la moneda de la factura).
- `greenter/report`: `summary.html.twig` muestra las operaciones gratuitas y su IGV (`SummaryDetail::gratuitas`).
- UPGRADE-6.0.md: `SummaryDetail::porcentajeIgv` es necesario en el resumen diario, sin él SUNAT lo rechaza (error `2992`).

## 6.0.0-beta.1 - 2026-12-29

Guía para actualizar desde 5.x: [UPGRADE-6.0.md](UPGRADE-6.0.md).

### Paquetes nuevos
- Nuevo paquete `greenter/cpe`: `Sunat` genera, firma, envía y consulta comprobantes por los servicios SOAP, elige el servicio según el documento y devuelve un `Result` con estado `Accepted`, `Rejected`, `Pending` o `Failed`.
- `greenter/cpe`: `TicketWaiter` consulta un ticket hasta obtener el resultado, y `Testing\FakeSunat` simula las respuestas de SUNAT para probar aplicaciones.
- `greenter/cpe`: `Certificate::fromPfx()` carga el certificado desde un PFX o P12.
- `greenter/cpe`: envío y consulta de guías de remisión con `GreCredentials`. `Sunat::beta()` exige la url de un API de pruebas, SUNAT no tiene uno.
- `greenter/cpe`: `Sunat::ose()` envía los comprobantes a un OSE, y `Connection` configura los tiempos de espera y las CA de confianza.
- `greenter/cpe`: `Sunat::cdr()` recupera el resultado de una factura o nota ya enviada (solo producción) y el tipo de error `NotFound` indica que SUNAT no la tiene registrada.
- Nuevo paquete `greenter/totals`: `TotalsCalculator` completa los importes de facturas, boletas y notas a partir del precio, la cantidad y la afectación al IGV de cada línea, calcula el ISC y otros tributos, aplica los descuentos, cargos, anticipos y redondeo, y añade el monto en letras (`AmountInWords`).
- Nuevo paquete `greenter/xml-utils` (`XmlLoader`, `XPathReader`, `DocumentTypeDetector`, `SignatureDigestReader`, `UblNs`): utilidades XML compartidas por `ws`, `lite`, `cpe`, `xml-parser` y `cpe-validator`.

### Cambios incompatibles
- Requerir `twig/twig` `^3.31.1` (sin versiones con CVEs conocidos).
- Se elimina el paquete `greenter/validator` (`SymfonyValidator`), `DocumentValidatorInterface` y la dependencia `symfony/validator`: usar `greenter/cpe-validator`, que aplica las reglas de SUNAT (ver UPGRADE-6.0.md).
- `greenter/xml`: si falta una fecha obligatoria (ejm: `fechaEmision`) se lanza `Greenter\Exception\MissingDateException`; antes se usaba la fecha actual sin avisar.
- Resumen diario: se elimina `SummaryDetail::mtoOperGratuitas` (`totalGratuitas`, catálogo 11: 05), que SUNAT desactiva a partir del 2027-01-01; usar `gratuitas` (`SummaryGratuitas`). `greenter/xml`, `greenter/report` y `greenter/xml-parser` dejan de escribirlo y leerlo.
- `Shipment::setContenedores()` solo acepta `Contenedor[]` (antes también textos), con otro valor lanza `InvalidArgumentException`.
- La versión mínima de PHP es `8.1`.
- Se elimina `FeFactory`, `FactoryInterface` y `See::getFactory()`: usar `DocumentProcessor`, `See::getLastXml()` y `See::getProcessor()`.
- `greenter/ws`: se eliminan las propiedades públicas `compressor`, `decompressor` y `cdrReader` de `BaseSunat`, usar `setCompressor()`, `setDecompressor()` y `setCdrReader()`.
- **Seguridad** `SoapClient` verifica el certificado TLS del servidor por defecto (ver UPGRADE-6.0.md si el servidor usa una CA propia).
- `SoapClient::__construct(?string $wsdl = '', array $parameters = [])`: parámetros con tipo.
- API GRE: los errores al obtener el token se informan en el resultado (HTTP 401 => error `0102`), `Api` ya no lanza `ApiException`.
- `GreSender` ya no extiende `BaseSunat`: dependencias por constructor (`CpeApiInterface` o `Closure` que lo crea) y `status()` se renombra a `getStatus()`.
- `See` y `Api` reciben el firmador como `XmlSignerInterface` (antes `SignedXml`, envolverlo en `SignedXmlSigner`); `setCertificate()` lanza `SignerNotConfigurableException` si se inyectó otro firmador (ver UPGRADE-6.0.md).
- Un namespace por paquete (ver la tabla en UPGRADE-6.0.md): `greenter/cpe-validator` => `Greenter\CpeValidator\`, `greenter/xml-parser` => `Greenter\XmlParser\`, `greenter/ws` => `Greenter\Ws\` (incluye `Ws\Zip` y `Ws\Api`) y las interfaces de `greenter/core` `ErrorCodeProviderInterface` y `ReportInterface` => `Greenter\Core\`. Los modelos (`Greenter\Model\*`), `See` y `Api` no cambian.
- `greenter/cpe-validator` usa los XSL de `thegreenter/sunat-xsl-reglas`: ejecuta sus validaciones con expresiones regulares (parámetro `motorRegex=php`, con `preg_match`) y se elimina `XsltFunctions::matches`, ver UPGRADE-6.0.md.
- `greenter/cpe-validator`: lanza `XslException` si el XSL no existe, no compila o falla al ejecutarse (antes podía devolver una lista vacía, como si el comprobante fuera válido).
- `greenter/core`: las propiedades de los modelos tienen tipo (el mismo de su setter, ejm: `?float`, `?string`); las subclases que redeclaren una propiedad `protected` deben usar el mismo tipo. Los montos siguen siendo `float` y los catálogos `string`.
- `Shipment` (`fecTraslado`, `fecEntregaBienes`) y `DetailAttribute` (`fecInicio`, `horaInicio`, `fecFin`) usan `DateTimeInterface` como el resto de modelos: aceptan `DateTimeImmutable` y sus getters devuelven `?DateTimeInterface`.
- Requerir `greenter/gre-api` `^2.0` (modelos `final` con `fromArray()`, parámetros `string`, ver UPGRADE-6.0.md) y `greenter/xmldsig` `^6.0` (PHP 8.1).
- Solo formatos vigentes (ver UPGRADE-6.0.md): `greenter/xml` genera factura, boleta y notas siempre en UBL 2.1 y la guía de remisión siempre en el formato 2022. Se eliminan las plantillas UBL 2.0 (`invoice2.0`, `notacr2.0`, `notadb2.0`, `partials/embededDespatch`) y la guía anterior a 2022, y las vigentes toman su nombre básico: `invoice2.1` => `invoice`, `notacr2.1` => `notacr`, `notadb2.1` => `notadb`, `despatch2022` => `despatch`, `partials/customer2.1` => `partials/customer`.
- `greenter/core`: se eliminan los campos que solo usaban los formatos eliminados: `BaseSale::$ublVersion`, `Invoice::$sumDsctoGlobal`, `$mtoDescuentos`, `$mtoCargos` y `$guiaEmbebida` (y la clase `EmbededDespatch`), `SaleDetail::$descuento`, `Detraction::$valueRef`, `Despatch::$version`, `$docBaja` y `$relDoc`, `Shipment::$numContenedor`, `$codPuerto` e `$indTransbordo`, y `Transportist::$placa`, `$choferTipoDoc` y `$choferDoc`, con sus getters y setters (ver UPGRADE-6.0.md).
- `greenter/report`: se elimina la plantilla `invoice2.html.twig`, usar `invoice.html.twig` (la de por defecto).
- Se eliminan `Greenter\Ws\Reader\XmlReader`, `Greenter\Ws\Reader\UblNs` y `Greenter\XmlParser\XmlReader` (usar `Greenter\XmlUtils\XPathReader` y `UblNs`). `XmlTypeResolver`, `XmlFilenameExtractor` y `DomCdrReader` ya no reciben un `XmlReader` en el constructor.
- XML inválido: `xml-parser` lanza `XmlParserException`, `ws` lanza `XmlReaderException` y `cpe-validator` lanza `InvalidXmlException` (antes se ignoraba el error). `XmlReaderException` extiende `Greenter\XmlUtils\InvalidXmlException`.
- Se elimina `Greenter\Report\XmlUtils`: usar `Greenter\XmlUtils\SignatureDigestReader` (lanza `InvalidXmlException` si el XML no es válido).
- #294 `greenter/xml-parser` solo lee los formatos vigentes: `InvoiceParser` y `NoteParser` leen factura, boleta y notas UBL 2.1 y `DespatchParser` la guía de remisión 2022 (remitente y transportista, `cbc:CustomizationID` 2.0), con los campos que genera `greenter/xml` (el XML generado desde el modelo leído es igual al original). Los XML UBL 2.0 y las guías anteriores a 2022 lanzan `XmlParserException`. Las fechas se leen en la hora de Perú (ver UPGRADE-6.0.md).
- `greenter/xml-parser`: `SummaryParser`, `VoidedParser`, `RetentionParser` y `PerceptionParser` leen todos los campos que genera `greenter/xml` (el XML generado desde el modelo leído es igual al original) y lanzan `XmlParserException` si el XML es de otro comprobante. Todos los parsers (también `ReceiptParser`) leen las fechas en la hora de Perú, sin importar la zona horaria del servidor (antes el resumen y la baja podían cambiar de día y de ID).
- Se elimina el paquete `greenter/xcodes` (`XmlErrorCodeProvider`, catálogo de errores de 2023). Los códigos de retorno vigentes están en `greenter/sunat-catalog`; `ErrorCodeProviderInterface` sigue disponible (ver UPGRADE-6.0.md).
- Se elimina el paquete `greenter/htmltopdf` (`PdfReport`) y la dependencia `mikehaertl/phpwkhtmltopdf`: `wkhtmltopdf` está archivado y sin mantenimiento. Convertir a PDF el HTML de `HtmlReport` con la librería que prefiera la aplicación (ver UPGRADE-6.0.md).
- Se elimina el paquete `greenter/data`: los documentos de ejemplo pasan a `tests/Fixtures` (`Tests\Fixtures\`), solo para los tests del monorepo.
- #281 Retención y percepción: el pago/cobro de cada documento relacionado es un solo `Payment` (XSD SUNAT `cac:Payment` `maxOccurs=1`): `RetentionDetail::setPagos()`/`getPagos()` => `setPago()`/`getPago()` y `PerceptionDetail::setCobros()`/`getCobros()` => `setCobro()`/`getCobro()` (ver UPGRADE-6.0.md).
- `greenter/core`: nombres de propiedades cortos y legibles según las reglas de validación de SUNAT, con sus getters, setters y atributos en las plantillas (ejm: `mtoIGV` => `igv`, `mtoImpVenta` => `total`, `company` => `emisor`, `client` => `cliente`, `details` => `items`, `ubigueo` => `ubigeo`, `rznSocial` => `razonSocial`). En `Summary` y `Voided`, `fecResumen`/`fecComunicacion` => `fechaEmision` y `fecGeneracion` => `fechaDocumentos`. `Note::docAfectado` (`Document`), `SummaryDetail::cliente` (`Client`) y `Vehicle::autorizacion` (`Autorizacion`) reemplazan a sus campos sueltos (`NoteParser` deja `docAfectado` en `null` si el XML no lo informa); los documentos referenciados (`Document`, `AdditionalDoc`, `Prepayment`) usan `tipo`/`numero` y los detalles de retención y percepción `numero`; `Direction` => `Location` y `Exchange` => `ExchangeRate`. El XML y el HTML generados no cambian (ver la tabla completa en UPGRADE-6.0.md).
- `greenter/ws`: `WSSESecurityHeader` escapa la contraseña en el XML (antes una clave SOL con `&` o `<` generaba una petición SOAP inválida). Si la escapabas a mano (ejm: `abc&amp;123`), pásala sin escapar (`abc&123`).

### Mejoras y correcciones
- Guía de remisión sin peso ni bienes, para el motivo 19 con documento 92 (cita del terminal portuario) y el motivo 08 parcial: `greenter/xml` no escribe el peso bruto, ni la cantidad, descripción y código del bien que no se asignaron (antes vacíos o en cero), y si la guía no tiene `items` escribe la línea sin datos que exige el XSD. `greenter/xml-parser` lee esa línea como una guía sin bienes, y `greenter/report` omite el peso si no se asignó.
- `greenter/report`: el SVG del código QR se genera más rápido y ocupa menos (la imagen es la misma), y se documenta el uso del caché de plantillas en el README.
- `greenter/report`: los espacios en blanco repetidos de las plantillas del paquete se reducen a uno al compilar, el HTML ocupa menos y se ve igual. Las plantillas propias y los valores del documento no se modifican.
- `greenter/report`: corrige el contenido que se perdía al convertir el HTML a PDF con Dompdf (ítems, cuotas, totales o pie, según el largo del comprobante). Las cuotas se muestran debajo de los totales (antes, a su izquierda). Las plantillas propias copiadas de las de Greenter deben aplicar el mismo cambio (ver UPGRADE-6.0.md).
- `greenter/report`: el HTML declara `DOCTYPE`, idioma y título (el nombre del comprobante).
- `greenter/cpe-validator`: `new XslValidator($parser, stopOnFirstError: false)` devuelve todos los errores y observaciones (por defecto se detiene en el primer error, como SUNAT).
- `greenter/cpe-validator`: valida la liquidación de compra (`04`), que `DocumentTypeDetector` de `greenter/xml-utils` ahora reconoce.
- `greenter/xml`: la clave del caché incluye el contenido de la plantilla, al actualizar el paquete ya no se usan las plantillas compiladas de la versión anterior.
- `greenter/xml`: los espacios entre etiquetas se eliminan al compilar la plantilla (antes en cada XML generado), y ya no se alteran los valores del documento que contienen `> <` ni los que solo tienen espacios.
- API GRE: el rechazo de las credenciales al obtener el token (HTTP 400 `access_denied`) se informa con el código `0102`, igual que un HTTP 401 (antes `API`). Los errores `API` incluyen el código HTTP en `Error::getHttpStatus()`.
- `ApiFactory::discardToken()` descarta el token guardado.
- `greenter/ws`: `SoapClient::setTimeout()` limita la espera de la respuesta (`connection_timeout` solo limita la conexión), también en una conexión ya abierta por una llamada anterior.
- Rendimiento: documentar la reutilización de la conexión con SUNAT al enviar varios comprobantes (README de `greenter/ws` y `greenter/cpe`).
- `greenter/ws`: `SummarySender` devuelve un error si la respuesta no incluye el ticket (antes `success` con ticket vacío).
- `ConsultCdrService`: una respuesta sin estado lanza `InvalidServiceResponseException`, igual que `ExtService`, y `statusMessage` es opcional (como indica el WSDL).
- API GRE: los errores de conexión (sin respuesta del servicio) se informan con el código `HTTP` (`CustomErrorCodes::CONNECTION_CODE`), igual que en los servicios SOAP (antes `API`).
- `greenter/xml`, retención y percepción: `cbc:PayableRoundingAmount` se escribe antes de `sac:SUNATTotalPaid` / `sac:SUNATTotalCashed` (antes después), como indica el XSD de `greenter/ubl-validator` 3.0.1.
- `greenter/ws`: requerir `nelexa/zip` `^4.1` (corrige dos fallos de seguridad en `extractTo()`, que Greenter no usa).
- `Api` recibe un `TokenStoreInterface` opcional para reutilizar el token de acceso entre peticiones (por defecto `InMemoryStore`).
- `See::getStatus()` usa el `ErrorCodeProviderInterface` configurado con `setCodeProvider()` (antes se ignoraba en la consulta de ticket).
- `greenter/ws`: los servicios SOAP reutilizan el lector del CDR entre respuestas.
- Nueva interfaz `Greenter\Services\StatusServiceInterface` (consulta de ticket), implementada por `ExtService` y `GreSender`.
- Nuevo `Greenter\Ws\Reader\CdrZipReader` para leer el CDR desde el zip, compartido por los servicios SOAP y REST.
- `AdditionalDoc::getNro()` devuelve `?string` (antes `string`, fallaba si no se había asignado).
- PHPStan nivel 6, con un baseline (`phpstan-baseline.neon`) para los errores existentes fuera de los modelos.
- `greenter/xml-parser`, resumen diario: corrige la base y el monto de la percepción (siempre 0) y lee exportación (`04`), gratuitas por tipo (`06`-`09` e IGV `9996`, `SummaryGratuitas`), IVAP, ICBPER, porcentaje de IGV, nombre del adquirente y moneda.
- `greenter/xml-parser`, retención y percepción: corrige provincia y departamento (estaban invertidos) y lee urbanización, país, nombre comercial del proveedor, redondeo y hora de emisión. Un documento relacionado sin datos de retención/percepción (ejm: nota de crédito) deja esos campos en `null` (antes 0 y la fecha actual) y sin pagos/cobros devuelve `null` (antes `[]`).
- `greenter/report` requiere `greenter/sunat-catalog` (Reglas de validación CPE 26.08.2026 y Validaciones GRE 06.11.2026): el filtro `catalog` muestra la descripción de SUNAT para los códigos que antes salían vacíos (ejm: tipo de documento de identidad `4` y `7`), con las mismas etiquetas de antes para los códigos que ya tenía.
- `greenter/report`: el motivo de traslado `19` se muestra como "Traslado de mercancía extranjera" (antes "Traslado a zona primaria", que no corresponde al catálogo 20 de SUNAT).
- CI: PHP 8.1, 8.3 y 8.4.
- #282 Documentar cómo obtener el XML sin firmar para enviarlo a un PSE: `$see->getProcessor()->build($document)` (ver UPGRADE-6.0.md).
- #250 API GRE: si SUNAT no informa `expires_in` (o no es positivo) al obtener el token, `ApiFactory` asume una vigencia de 3600s y lo reutiliza (antes fallaba en 5.x con `TypeError` y en 6.0 pedía un token nuevo en cada envío).
- `XmlFilenameExtractor`: corregir el nombre de la guía de remisión, el RUC se lee de `cac:Party/cac:PartyIdentification` (formato 2022) y el tipo de `cbc:DespatchAdviceTypeCode` (09 o 31, antes siempre 09). Ya no se lee el RUC del formato anterior a 2022.
- #309 `greenter/xml`: se agregan al catálogo 05 los tributos `3000` (IR) y `7152` (ICBPER).
- #307 `greenter/xml`, guía de remisión y notas: se escribe el valor de un atributo de línea cuando es `0` (antes se omitía).

## 5.5.0 - 2026-11-27
- #285 Actualizar el factor ICBPER al valor vigente 0.5 (desde 2023)
- Factura, boleta y notas 2.1: alinear formato y campos con las reglas de validación SUNAT (26.08.2026)
- Retención/Percepción: alinear campos con las reglas de validación SUNAT (26.08.2026)
- Resumen diario: nodo del adquiriente opcional, razón social del adquiriente (`clienteNombre`), operaciones gratuitas por tipo (catálogo 11: 06-09) e IGV de gratuitas (tributo 9996) en `SummaryDetail::gratuitas` (`SummaryGratuitas`).
- Resumen diario: `SummaryDetail::mtoOperGratuitas` (catálogo 11: 05) queda deprecado (usar `SummaryGratuitas`), SUNAT lo desactiva a partir del 2027-01-01.
- XML: `See` y `Api` usan por defecto la opción de Twig `autoescape => 'html'` (antes `false`): los textos fuera de CDATA (direcciones de la guía, nombres del conductor, correos, etc.) se escapan.
- **Seguridad** SOAP: nuevo `SoapClient::createSecure()` / `SoapClient::secureParameters()` y `See::__construct(?SoapClient $wsClient)` para verificar el certificado TLS de SUNAT. El cliente por defecto aún no lo verifica; lo hará en v6.
- **Seguridad** `greenter/xcodes`: corregir inyección XPath en `XmlErrorCodeProvider::getValue()`; el catálogo de códigos se carga una sola vez por proceso.
- Requerir `twig/twig` `^3.11.3` (excluye versiones con CVEs conocidos).
- `XmlBuilderResolver`: mapa explícito documento => builder con soporte de subclases de los modelos, `register()` para builders propios (accesible con `See::getBuilderResolver()` y `Api::getBuilderResolver()`) y reutilización de builders/Twig entre envíos.
- `WsSenderResolver`, `CustomMetadataFactory` (validator) y `DefaultTemplateResolver` (report) soportan subclases de los modelos. La metadata de validación se reutiliza por clase y versión.
- Notas de crédito y débito 2.1: los subtotales por tipo de operación (gravadas, inafectas, exoneradas, gratuitas y exportación) se informan aun cuando sean cero, igual que en la factura 2.1.
- Plantillas XML: las plantillas de comprobantes quedan en `Templates/` y los parciales en `Templates/partials/`. Nuevos parciales comunes para la firma (`signature`), el adquirente de factura y notas 2.1 (`customer2.1`) y la dirección con ubigeo (`ubigeoAddress`).
- Plantillas XML: se quita `{% apply spaceless %}` (filtro deprecado desde Twig 3.12 y eliminado en Twig 4); `TwigBuilder::render()` elimina los espacios entre etiquetas igual que `spaceless`. El XML generado no cambia.
- Corrección de ID de firma en los comprobantes: `cac:Signature/cac:DigitalSignatureAttachment/cac:ExternalReference/cbc:URI` cambia de `#GREENTER-SIGN` a `#GreenterSign`, el `Id` de `ds:Signature` que genera `greenter/xmldsig`.
- Migrar configuración de PHP CS Fixer a v3 (`.php-cs-fixer.dist.php`).
- Tests golden del XML generado, tests de escape XML y tests de `greenter/core`.
- Nuevo `Greenter\Processor\DocumentProcessor` (`greenter/lite`): construir XML => firmar => enviar, con sus dependencias en el constructor y sin estado entre envíos. `See` y `Api` lo usan internamente (`See::getProcessor()`, `Api::getProcessor()`).
- `See::getLastXml()` y `See::__construct(?SoapClient $wsClient, ?SignedXml $signer)`.
- **Deprecado** `FeFactory` y `See::getFactory()`: usar `DocumentProcessor`, `See::getLastXml()` y `See::getProcessor()`. Se eliminan en v6.
- **Deprecado** `greenter/ws`: las propiedades públicas `compressor`, `decompressor` y `cdrReader` de `BaseSunat`, usar `setCompressor()`, `setDecompressor()` y `setCdrReader()`. Se eliminan en v6.
- Contrato de errores: nueva interfaz `Greenter\Exception\GreenterException`, implementada por las excepciones de Greenter. Los errores de negocio se siguen informando en el resultado (`BaseResult::getError()`).
- `See::sendXmlFile()` lanza `XmlReaderException` si el contenido no es XML y `DocumentNoSupportException` si no es un comprobante soportado.
- `WsSenderResolver` reutiliza los servicios de envío entre documentos.
- SOAP: SUNAT responde las credenciales inválidas con un HTTP 401 sin sobre SOAP; el error se reporta con el código `0102` (Usuario o contraseña incorrectos) en lugar de `HTTP`.


- #284 dirección de entrega opcional, para declarar solo el país del servicio exportado.
- #283 Retención/Percepción: `CityName` es la provincia y `CountrySubentity` el departamento.
- #274 Soportar `sac:ExceptionalIndicator` (`indExcepcional`) en comprobante de Percepción.
- #276 CI: tests unitarios separados de los de integración (SUNAT beta ya no bloquea PRs).
- Corregir parámetros implícitamente nullable (deprecación PHP 8.4).
- Registrar filtros y funciones Twig del reporte con instancias (compatibilidad con Psalm 5.26).
- #258 Retención/Percepción: agregar `Payment::numero` (número de cuota) usado en `cac:Payment/cbc:ID`, validar un solo pago/cobro por detalle de retención y percepción (XSD SUNAT) y leer número/fecha de pago por nodo en los parsers.

## 5.0.0 - 2023-05-01
- #206 Agregar xml para nueva Guia de Remisión. 
- #209 Cambiar versión mínima de PHP a `7.4`
- #213 Agregar GRE cliente REST.

## 4.3.4 - 2022-11-21

- #200 Agregar campos faltantes a Nota de Debito
- #204 Soporte para symfony 6

## 4.3.3 - 2022-07-19
- #199 Corrección descuento código 05
- #197 Phpstan v1

## 4.3.1 - 2021-06-04
- #175 Inclusión de tag `<Signature>` en guía remisión.

## 4.3.1 - 2021-03-20
- Corregir lectura de CDR cuando los `namespaces` xml sean diferentes al por defecto.
- Incluir el detalle de `SoapFault` en forma codificada, ya que puede ser una estructura compleja.
- Incluir flujo de `CI` para sincronizar monorepo en `dev-master`.

## 4.3.0 - 2021-03-06
- Incluir validaciones de forma de pago en `greenter/validator`
- Actualizar versión de paquetes para permitir instalación en PHP 8
- Eliminar extension php `fileinfo`
- Actualizar códigos de retorno a la fecha `2021-01-29`

## 4.2.0 - 2021-02-06
- Agregar forma de Pago según resolución **Nº 000193-2020/SUNAT**
- Corrección zona horaria Lima en nombres de archivo para Resumen diario y C. de bajas. 

## 4.1.1 - 2020-11-29
- Los parámetros para métodos `ConsultCdrService::getStatus` y `ConsultCdrService::getStatusCdr` ahora son de tipado estricto. 
- Se incluyó un error personalizado cuando el CDR no es encontrado en la respuesta de SUNAT.
- Corrección de método `php:match` XSLT en `cpe-validator`.
- Soporte para `PHP 8`.

## v4.1.0 - 2020-09-20
- Uso de compresión y decompresión en memoria #145
- Validación de zip vacío en `getStatus` #144
- Configuración de código Unidad `NIU`, en impuesto a la bolsa `ICBPER`.

## v4.0.2 - 2020-08-22
- Configurar zona horaria por defecto a `America/Lima` en xml,report.
- Nuevo paquete `greenter/cpe-validator`, permite realizar las validaciones con los archivos XSL de Sunat SFS.
- Eliminación de validaciones complejas de `greenter/validator`, en favor de `cpe-validator`.

## v4.0.0 - 2020-08-09

- La versión mínima de PHP es `7.2`
- Los paquetes principales ahora se manejaran en `thegreenter/greenter` monorepo.
- Se configuró tipos estrictos en la mayoría de clases.
- Se añadió un nuevo campo: otros descuentos `sumOtrosDescuentos`, para diferenciarlo de `mtoDescuentos` (UBL 2.0).
- Debido a que el monorepo incluye la mayoría de paquetes, se agregó un nuevo paquete `greenter/lite` que representará al anterior `greenter/greenter`. 
- `See::setCachePath()` solo aceptara `string|null`, para deshabilitar el cache enviar `null`.
- `PdfReport::render()` retornará solo `string|null`, donde `null` indica que hubo un error.
- Un nuevo método `See::sendXmlFile($xml)` para enviar xml previamente generados.
- Se formateo el nodo de firma, para incluirlo en una sola línea.
- Un nuevo método `See::setClaveSOL()`, para evitar confusión en las credenciales.
- Se eliminó **Nro Resolución** en los PDF, los que quieran incluirlo, podrán hacerlo desde leyendas.
- Se quitó la clase `Notification` y otros relacionados, finalmente nunca se concluyó alguna implementación útil.   
