<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Contrato;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\MedioPago;
use Greenter\Model\Sale\SalePerception;
use Greenter\Model\Sale\TramoTransporte;
use Greenter\Model\Sale\TransporteCarga;
use Greenter\Model\Sale\VehiculoTransporte;
use Greenter\Xml\Builder\InvoiceBuilder;
use Greenter\XmlParser\InvoiceParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\BoletaStore;
use Tests\Fixtures\Generator\InvoiceDiscountStore;
use Tests\Fixtures\Generator\InvoiceFullStore;
use Tests\Fixtures\Generator\InvoiceIcbperStore;
use Tests\Fixtures\Generator\InvoiceIvapStore;
use Tests\Fixtures\Generator\InvoicePagoCreditoStore;
use Tests\Fixtures\Generator\InvoiceStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Factura y boleta UBL 2.1: XML generado por greenter/xml => modelo => el mismo XML.
 */
class InvoiceParserTest extends TestCase
{
    /**
     * @dataProvider storeProvider
     */
    public function testRoundTripStores(string $store): void
    {
        $this->assertRoundTrip($this->create($store));
    }

    public function storeProvider(): array
    {
        return [
            'factura' => [InvoiceStore::class],
            'factura completa' => [InvoiceFullStore::class],
            'boleta' => [BoletaStore::class],
            'descuentos y cargos' => [InvoiceDiscountStore::class],
            'icbper' => [InvoiceIcbperStore::class],
            'ivap' => [InvoiceIvapStore::class],
            'pago al crédito' => [InvoicePagoCreditoStore::class],
        ];
    }

    /**
     * @dataProvider customizeProvider
     */
    public function testRoundTrip(callable $customize): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $customize($invoice);

        $this->assertRoundTrip($invoice);
    }

    public function customizeProvider(): array
    {
        return [
            'detracción, medio de pago y agente de ventas' => [function (Invoice $invoice) {
                $invoice->setTipoOperacion('1001')
                    ->setDetraccion($this->createDetraccion())
                    ->setMedioPago((new MedioPago())->setCodigo('006')->setAutorizacion('VISA-482913'))
                    ->setAgenteVentas((new Client())->setTipoDoc('6')->setNumDoc('20100123456'));
            }],
            'medio de pago sin autorización' => [function (Invoice $invoice) {
                $invoice->setMedioPago((new MedioPago())->setCodigo('001'));
            }],
            'transporte de carga' => [function (Invoice $invoice) {
                $invoice->setTipoOperacion('1004')
                    ->setDetraccion($this->createDetraccion());
                $invoice->getItems()[0]->setTransporteCarga($this->createTransporteCarga());
            }],
            'contrato y participantes' => [function (Invoice $invoice) {
                $invoice->setContrato((new Contrato())->setNumero('CCE-2026-014')->setTipo('1')
                    ->setDescripcion('CONSORCIO VIAL DEL SUR')->setPorcentaje(35.5))
                    ->setParticipantes([(new Client())->setTipoDoc('6')->setNumDoc('20601234567')->setRazonSocial('CONSTRUCTORA ANDINA S.A.C.')]);
            }],
            'observación, incoterm, ubicación del adquirente, redondeo y documentos relacionados' => [function (Invoice $invoice) {
                $invoice->setObservacion('ENTREGA EN ALMACÉN & OFICINA')
                    ->setIncoterm('FOB')
                    ->setRedondeo(-0.04)
                    ->setDocsRelacionados([(new Document())->setTipo('99')->setNumero('OC-2026-1')])
                    ->setDireccionDestino((new Address())->setUbigeo('040101')->setDireccion('CALLE MERCADERES 120'));
            }],
            'atributos y GTIN del ítem' => [function (Invoice $invoice) {
                $invoice->getItems()[0]->setGtin('7750182000014')
                    ->setCodSunat('10191509')
                    ->setAtributos([
                        (new DetailAttribute())->setCodigo('7000')->setNombre('Gastos Art. 37 Renta')->setValor('1'),
                        (new DetailAttribute())->setCodigo('4003')->setNombre('Fecha de ingreso')
                            ->setFechaInicio(new DateTime('2026-11-30'))->setHoraInicio(new DateTime('2026-11-30 08:30:00'))
                            ->setFechaFin(new DateTime('2026-12-02'))->setDuracion(2),
                        (new DetailAttribute())->setCodigo('3050')->setNombre('Número de asiento')->setCantidad(1.5)->setUnidad('KGM'),
                    ]);
            }],
            'percepción del catálogo 53 y cargos globales' => [function (Invoice $invoice) {
                $invoice->setTipoOperacion('2001')
                    ->setPercepcion((new SalePerception())->setRegimen('51')->setTasa(0.02)->setBase(236)->setMonto(4.72)->setTotal(240.72))
                    ->setCargos([(new Charge())->setCodigo('50')->setFactor(0.1)->setMonto(20)->setBase(200)]);
            }],
            'sin vendedor, guías ni anticipos' => [function (Invoice $invoice) {
                $invoice->setVendedor(null)
                    ->setGuias(null)
                    ->setAnticipos(null)
                    ->setTotalAnticipos(null)
                    ->setPercepcion(null)
                    ->setFechaVencimiento(null)
                    ->setOrdenCompra(null);
            }],
        ];
    }

    public function testFields(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setFechaEmision(new DateTime('2026-11-30 22:15:30', new DateTimeZone('America/Lima')))
            ->setTipoOperacion('0101')
            ->setObservacion('NOTA')
            ->getEmisor()->getDomicilio()->setDepartamento('AREQUIPA')->setProvincia('CAYLLOMA')->setDistrito('CHIVAY');

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($this->build($invoice));

        $this->assertSame(['01', 'F001', '123', '0101', 'PEN'], [$parsed->getTipoDoc(), $parsed->getSerie(),
            $parsed->getCorrelativo(), $parsed->getTipoOperacion(), $parsed->getMoneda()]);
        // greenter/xml escribe la fecha en la hora de Perú; el parser la lee en esa misma zona.
        $this->assertSame('2026-11-30 22:15:30 America/Lima', $parsed->getFechaEmision()->format('Y-m-d H:i:s e'));
        $this->assertSame('NOTA', $parsed->getObservacion());

        $company = $parsed->getEmisor();
        $this->assertSame(['20123456789', 'GREENTER', 'GREENTER S.A.C.', 'admin@greenter.com', '01-234455'], [$company->getRuc(),
            $company->getNombreComercial(), $company->getRazonSocial(), $company->getEmail(), $company->getTelefono()]);
        $address = $company->getDomicilio();
        $this->assertSame(['150101', 'AREQUIPA', 'CAYLLOMA', 'CHIVAY', 'CASUARINAS', 'AV NEW DEÁL 123', '0000', 'PE'], [
            $address->getUbigeo(), $address->getDepartamento(), $address->getProvincia(), $address->getDistrito(),
            $address->getUrbanizacion(), $address->getDireccion(), $address->getCodLocal(), $address->getPais(),
        ]);
        $this->assertSame(['6', '20000000001', 'EMPRESA 1 S.A.C.'], [$parsed->getCliente()->getTipoDoc(),
            $parsed->getCliente()->getNumDoc(), $parsed->getCliente()->getRazonSocial()]);

        $this->assertSame([200.0, 36.0, 0.0, 0.0, 12.0, 2.0, 38.0], [$parsed->getTotalGravadas(), $parsed->getIgv(),
            $parsed->getTotalExoneradas(), $parsed->getTotalInafectas(), $parsed->getTotalGratuitas(),
            $parsed->getIsc(), $parsed->getTotalImpuestos()]);
        $this->assertSame([200.0, 236.0, 24.0, 120.24, 236.0], [$parsed->getValorVenta(), $parsed->getPrecioVenta(),
            $parsed->getOtrosDescuentos(), $parsed->getTotalAnticipos(), $parsed->getTotal()]);

        $this->assertSame(['01', 2.0, 3.0, 2.0, 4.0], [$parsed->getPercepcion()->getRegimen(), $parsed->getPercepcion()->getMonto(),
            $parsed->getPercepcion()->getBase(), $parsed->getPercepcion()->getTasa(), $parsed->getPercepcion()->getTotal()]);
        $this->assertSame([['0001-211', '01', 100.0], ['0001-213', '01', 120.0]], array_map(fn ($ant) => [$ant->getNumDoc(),
            $ant->getTipoDoc(), $ant->getTotal()], $parsed->getAnticipos()));
        $this->assertNull($parsed->getDocsRelacionados());
        $this->assertSame([['09', 'T001-213'], ['09', '001-442']], array_map(fn ($doc) => [$doc->getTipo(), $doc->getNumero()],
            $parsed->getGuias()));
        $this->assertSame('Contado', $parsed->getFormaPago()->getTipo());
        $this->assertSame(['150101', 'ALGARROBOS 1650'], [$parsed->getDireccionEntrega()->getUbigeo(),
            $parsed->getDireccionEntrega()->getDireccion()]);

        $detail = $parsed->getItems()[0];
        $this->assertSame([2.0, 'NIU', 'C023', 'PRODUCTO 1', 100.0, 50.0, 12.0, null], [$detail->getCantidad(), $detail->getUnidad(),
            $detail->getCodigo(), $detail->getDescripcion(), $detail->getValorVenta(), $detail->getValorUnitario(),
            $detail->getValorGratuito(), $detail->getPrecioUnitario()]);
        $this->assertSame([100.0, 18.0, 18.0, '10', 10.0, 3.0, 0.5, '03', 21.0], [$detail->getBaseIgv(), $detail->getIgv(),
            $detail->getPorcentajeIgv(), $detail->getAfectacionIgv(), $detail->getBaseIsc(), $detail->getIsc(),
            $detail->getPorcentajeIsc(), $detail->getSistemaIsc(), $detail->getTotalImpuestos()]);
        $this->assertSame(['00', 5.0, 5.0, 100.0], [$parsed->getItems()[1]->getDescuentos()[0]->getCodigo(),
            $parsed->getItems()[1]->getDescuentos()[0]->getFactor(), $parsed->getItems()[1]->getDescuentos()[0]->getMonto(),
            $parsed->getItems()[1]->getDescuentos()[0]->getBase()]);
    }

    public function testFieldsDetraccionYTransporte(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setDetraccion($this->createDetraccion())
            ->setMedioPago((new MedioPago())->setCodigo('006')->setAutorizacion('VISA-482913'))
            ->setAgenteVentas((new Client())->setTipoDoc('6')->setNumDoc('20100123456'));
        $invoice->getItems()[0]->setTransporteCarga($this->createTransporteCarga());

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($this->build($invoice));

        $detraccion = $parsed->getDetraccion();
        $this->assertSame(['001', '0004-3342343243', '014', 4.0, 37.76], [$detraccion->getMedioPago(),
            $detraccion->getCuenta(), $detraccion->getCodBien(), $detraccion->getPorcentaje(), $detraccion->getMonto()]);
        $this->assertSame(['006', 'VISA-482913'], [$parsed->getMedioPago()->getCodigo(), $parsed->getMedioPago()->getAutorizacion()]);
        $this->assertSame(['6', '20100123456'], [$parsed->getAgenteVentas()->getTipoDoc(), $parsed->getAgenteVentas()->getNumDoc()]);

        $transporte = $parsed->getItems()[0]->getTransporteCarga();
        $this->assertSame(['150101', 'AV. ARGENTINA 2450, LIMA', '040101', 'CALLE MERCADERES 120, AREQUIPA', 'LIMA - AREQUIPA'], [
            $transporte->getOrigen()->getUbigeo(), $transporte->getOrigen()->getDireccion(),
            $transporte->getDestino()->getUbigeo(), $transporte->getDestino()->getDireccion(), $transporte->getDetalleViaje(),
        ]);
        $this->assertSame([1200.0, 1000.0, 1100.0], [$transporte->getValorReferencial(), $transporte->getValorCargaEfectiva(),
            $transporte->getValorCargaUtil()]);
        $tramo = $transporte->getTramos()[0];
        $this->assertSame(['1', '150101', '040101', 'PANAMERICANA SUR', 950.0, 1050.0], [$tramo->getId(), $tramo->getUbigeoOrigen(),
            $tramo->getUbigeoDestino(), $tramo->getDescripcion(), $tramo->getValorCargaEfectiva(), $tramo->getValorCargaNominal()]);
        $vehiculo = $tramo->getVehiculos()[0];
        $this->assertSame(['T3S3', 30.0, 28.5, 40.0, false], [$vehiculo->getConfiguracion(), $vehiculo->getCargaUtil(),
            $vehiculo->getCargaEfectiva(), $vehiculo->getValorReferencialTm(), $vehiculo->isRetornoVacio()]);
        $this->assertNull($parsed->getItems()[1]->getTransporteCarga());
    }

    /**
     * La percepción es el cargo con código del catálogo 53, aunque no sea el último cargo.
     */
    public function testPerceptionByCode(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setPercepcion((new SalePerception())->setRegimen('51')->setTasa(0.02)->setBase(236)->setMonto(4.72)->setTotal(240.72));
        $xml = $this->build($invoice);
        $cargo = '<cac:AllowanceCharge><cbc:ChargeIndicator>true</cbc:ChargeIndicator><cbc:AllowanceChargeReasonCode>50</cbc:AllowanceChargeReasonCode>'
            .'<cbc:Amount currencyID="PEN">20.00</cbc:Amount><cbc:BaseAmount currencyID="PEN">200.00</cbc:BaseAmount></cac:AllowanceCharge>';
        $xml = preg_replace('#<cac:TaxTotal>#', $cargo.'<cac:TaxTotal>', $xml, 1);

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($xml);

        $this->assertSame(['51', 4.72, 240.72], [$parsed->getPercepcion()->getRegimen(), $parsed->getPercepcion()->getMonto(),
            $parsed->getPercepcion()->getTotal()]);
        $this->assertCount(1, $parsed->getCargos());
        $this->assertSame('50', $parsed->getCargos()[0]->getCodigo());
    }

    public function testFromDocument(): void
    {
        $doc = new \DOMDocument();
        $doc->loadXML($this->build($this->create(InvoiceStore::class)));

        $this->assertSame('F001', (new InvoiceParser())->parse($doc)->getSerie());
    }

    /**
     * Solo se soporta UBL 2.1.
     *
     * @dataProvider unsupportedProvider
     */
    public function testUnsupported(string $xml, string $message): void
    {
        $this->expectException(XmlParserException::class);
        $this->expectExceptionMessage($message);

        (new InvoiceParser())->parse($xml);
    }

    public function unsupportedProvider(): array
    {
        $xml = $this->build($this->create(InvoiceStore::class));

        return [
            'UBL 2.0' => [str_replace('<cbc:UBLVersionID>2.1<', '<cbc:UBLVersionID>2.0<', $xml), 'Versión UBL no soportada (2.0)'],
            'sin UBLVersionID' => [str_replace('<cbc:UBLVersionID>2.1</cbc:UBLVersionID>', '', $xml), 'sin cbc:UBLVersionID'],
            'otro comprobante' => ['<CreditNote xmlns="urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2"/>', 'Invoice'],
        ];
    }

    private function createDetraccion(): Detraction
    {
        return (new Detraction())
            ->setMedioPago('001')
            ->setCuenta('0004-3342343243')
            ->setCodBien('014')
            ->setPorcentaje(4)
            ->setMonto(37.76);
    }

    private function createTransporteCarga(): TransporteCarga
    {
        return (new TransporteCarga())
            ->setOrigen((new Address())->setUbigeo('150101')->setDireccion('AV. ARGENTINA 2450, LIMA'))
            ->setDestino((new Address())->setUbigeo('040101')->setDireccion('CALLE MERCADERES 120, AREQUIPA'))
            ->setDetalleViaje('LIMA - AREQUIPA')
            ->setValorReferencial(1200)
            ->setValorCargaEfectiva(1000)
            ->setValorCargaUtil(1100)
            ->setTramos([(new TramoTransporte())
                ->setId('1')
                ->setUbigeoOrigen('150101')
                ->setUbigeoDestino('040101')
                ->setDescripcion('PANAMERICANA SUR')
                ->setValorCargaEfectiva(950)
                ->setValorCargaNominal(1050)
                ->setVehiculos([(new VehiculoTransporte())
                    ->setConfiguracion('T3S3')
                    ->setCargaUtil(30)
                    ->setCargaEfectiva(28.5)
                    ->setValorReferencialTm(40)
                    ->setRetornoVacio(false)]),
            ]);
    }

    private function assertRoundTrip(Invoice $invoice): void
    {
        $xml = $this->build($invoice);

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    private function create(string $store): Invoice
    {
        /** @var Invoice $invoice */
        $invoice = (new GeneratorFactory())->create($store)->create();

        return $invoice;
    }

    private function build(Invoice $invoice): string
    {
        return (string)(new InvoiceBuilder(['cache' => false, 'strict_variables' => true]))->build($invoice);
    }
}
