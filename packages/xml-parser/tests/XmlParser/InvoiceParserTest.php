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
                $invoice->getDetails()[0]->setTransporteCarga($this->createTransporteCarga());
            }],
            'contrato y participantes' => [function (Invoice $invoice) {
                $invoice->setContrato((new Contrato())->setNumero('CCE-2026-014')->setTipo('1')
                    ->setDescripcion('CONSORCIO VIAL DEL SUR')->setPorcentaje(35.5))
                    ->setParticipantes([(new Client())->setTipoDoc('6')->setNumDoc('20601234567')->setRznSocial('CONSTRUCTORA ANDINA S.A.C.')]);
            }],
            'observación, incoterm, ubicación del adquirente, redondeo y documentos relacionados' => [function (Invoice $invoice) {
                $invoice->setObservacion('ENTREGA EN ALMACÉN & OFICINA')
                    ->setIncoterm('FOB')
                    ->setRedondeo(-0.04)
                    ->setRelDocs([(new Document())->setTipoDoc('99')->setNroDoc('OC-2026-1')])
                    ->setDireccionDestino((new Address())->setUbigueo('040101')->setDireccion('CALLE MERCADERES 120'));
            }],
            'atributos y GTIN del ítem' => [function (Invoice $invoice) {
                $invoice->getDetails()[0]->setCodProdGS1('7750182000014')
                    ->setCodProdSunat('10191509')
                    ->setAtributos([
                        (new DetailAttribute())->setCode('7000')->setName('Gastos Art. 37 Renta')->setValue('1'),
                        (new DetailAttribute())->setCode('4003')->setName('Fecha de ingreso')
                            ->setFecInicio(new DateTime('2026-11-30'))->setHoraInicio(new DateTime('2026-11-30 08:30:00'))
                            ->setFecFin(new DateTime('2026-12-02'))->setDuracion(2),
                        (new DetailAttribute())->setCode('3050')->setName('Número de asiento')->setCantidad(1.5)->setUnidad('KGM'),
                    ]);
            }],
            'percepción del catálogo 53 y cargos globales' => [function (Invoice $invoice) {
                $invoice->setTipoOperacion('2001')
                    ->setPerception((new SalePerception())->setCodReg('51')->setPorcentaje(0.02)->setMtoBase(236)->setMto(4.72)->setMtoTotal(240.72))
                    ->setCargos([(new Charge())->setCodTipo('50')->setFactor(0.1)->setMonto(20)->setMontoBase(200)]);
            }],
            'sin vendedor, guías ni anticipos' => [function (Invoice $invoice) {
                $invoice->setSeller(null)
                    ->setGuias(null)
                    ->setAnticipos(null)
                    ->setTotalAnticipos(null)
                    ->setPerception(null)
                    ->setFecVencimiento(null)
                    ->setCompra(null);
            }],
        ];
    }

    public function testFields(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setFechaEmision(new DateTime('2026-11-30 22:15:30', new DateTimeZone('America/Lima')))
            ->setTipoOperacion('0101')
            ->setObservacion('NOTA')
            ->getCompany()->getAddress()->setDepartamento('AREQUIPA')->setProvincia('CAYLLOMA')->setDistrito('CHIVAY');

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($this->build($invoice));

        $this->assertSame('2.1', $parsed->getUblVersion());
        $this->assertSame(['01', 'F001', '123', '0101', 'PEN'], [$parsed->getTipoDoc(), $parsed->getSerie(),
            $parsed->getCorrelativo(), $parsed->getTipoOperacion(), $parsed->getTipoMoneda()]);
        // greenter/xml escribe la fecha en la hora de Perú; el parser la lee en esa misma zona.
        $this->assertSame('2026-11-30 22:15:30 America/Lima', $parsed->getFechaEmision()->format('Y-m-d H:i:s e'));
        $this->assertSame('NOTA', $parsed->getObservacion());

        $company = $parsed->getCompany();
        $this->assertSame(['20123456789', 'GREENTER', 'GREENTER S.A.C.', 'admin@greenter.com', '01-234455'], [$company->getRuc(),
            $company->getNombreComercial(), $company->getRazonSocial(), $company->getEmail(), $company->getTelephone()]);
        $address = $company->getAddress();
        $this->assertSame(['150101', 'AREQUIPA', 'CAYLLOMA', 'CHIVAY', 'CASUARINAS', 'AV NEW DEÁL 123', '0000', 'PE'], [
            $address->getUbigueo(), $address->getDepartamento(), $address->getProvincia(), $address->getDistrito(),
            $address->getUrbanizacion(), $address->getDireccion(), $address->getCodLocal(), $address->getCodigoPais(),
        ]);
        $this->assertSame(['6', '20000000001', 'EMPRESA 1 S.A.C.'], [$parsed->getClient()->getTipoDoc(),
            $parsed->getClient()->getNumDoc(), $parsed->getClient()->getRznSocial()]);

        $this->assertSame([200.0, 36.0, 0.0, 0.0, 12.0, 2.0, 38.0], [$parsed->getMtoOperGravadas(), $parsed->getMtoIGV(),
            $parsed->getMtoOperExoneradas(), $parsed->getMtoOperInafectas(), $parsed->getMtoOperGratuitas(),
            $parsed->getMtoISC(), $parsed->getTotalImpuestos()]);
        $this->assertSame([200.0, 236.0, 24.0, 120.24, 236.0], [$parsed->getValorVenta(), $parsed->getSubTotal(),
            $parsed->getSumOtrosDescuentos(), $parsed->getTotalAnticipos(), $parsed->getMtoImpVenta()]);

        $this->assertSame(['01', 2.0, 3.0, 2.0, 4.0], [$parsed->getPerception()->getCodReg(), $parsed->getPerception()->getMto(),
            $parsed->getPerception()->getMtoBase(), $parsed->getPerception()->getPorcentaje(), $parsed->getPerception()->getMtoTotal()]);
        $this->assertSame([['0001-211', '01', 100.0], ['0001-213', '01', 120.0]], array_map(fn ($ant) => [$ant->getNroDocRel(),
            $ant->getTipoDocRel(), $ant->getTotal()], $parsed->getAnticipos()));
        $this->assertNull($parsed->getRelDocs());
        $this->assertSame([['09', 'T001-213'], ['09', '001-442']], array_map(fn ($doc) => [$doc->getTipoDoc(), $doc->getNroDoc()],
            $parsed->getGuias()));
        $this->assertSame('Contado', $parsed->getFormaPago()->getTipo());
        $this->assertSame(['150101', 'ALGARROBOS 1650'], [$parsed->getDireccionEntrega()->getUbigueo(),
            $parsed->getDireccionEntrega()->getDireccion()]);

        $detail = $parsed->getDetails()[0];
        $this->assertSame([2.0, 'NIU', 'C023', 'PRODUCTO 1', 100.0, 50.0, 12.0, null], [$detail->getCantidad(), $detail->getUnidad(),
            $detail->getCodProducto(), $detail->getDescripcion(), $detail->getMtoValorVenta(), $detail->getMtoValorUnitario(),
            $detail->getMtoValorGratuito(), $detail->getMtoPrecioUnitario()]);
        $this->assertSame([100.0, 18.0, 18.0, '10', 10.0, 3.0, 0.5, '03', 21.0], [$detail->getMtoBaseIgv(), $detail->getIgv(),
            $detail->getPorcentajeIgv(), $detail->getTipAfeIgv(), $detail->getMtoBaseIsc(), $detail->getIsc(),
            $detail->getPorcentajeIsc(), $detail->getTipSisIsc(), $detail->getTotalImpuestos()]);
        $this->assertSame(['00', 5.0, 5.0, 100.0], [$parsed->getDetails()[1]->getDescuentos()[0]->getCodTipo(),
            $parsed->getDetails()[1]->getDescuentos()[0]->getFactor(), $parsed->getDetails()[1]->getDescuentos()[0]->getMonto(),
            $parsed->getDetails()[1]->getDescuentos()[0]->getMontoBase()]);
    }

    public function testFieldsDetraccionYTransporte(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setDetraccion($this->createDetraccion())
            ->setMedioPago((new MedioPago())->setCodigo('006')->setAutorizacion('VISA-482913'))
            ->setAgenteVentas((new Client())->setTipoDoc('6')->setNumDoc('20100123456'));
        $invoice->getDetails()[0]->setTransporteCarga($this->createTransporteCarga());

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($this->build($invoice));

        $detraccion = $parsed->getDetraccion();
        $this->assertSame(['001', '0004-3342343243', '014', 4.0, 37.76], [$detraccion->getCodMedioPago(),
            $detraccion->getCtaBanco(), $detraccion->getCodBienDetraccion(), $detraccion->getPercent(), $detraccion->getMount()]);
        $this->assertSame(['006', 'VISA-482913'], [$parsed->getMedioPago()->getCodigo(), $parsed->getMedioPago()->getAutorizacion()]);
        $this->assertSame(['6', '20100123456'], [$parsed->getAgenteVentas()->getTipoDoc(), $parsed->getAgenteVentas()->getNumDoc()]);

        $transporte = $parsed->getDetails()[0]->getTransporteCarga();
        $this->assertSame(['150101', 'AV. ARGENTINA 2450, LIMA', '040101', 'CALLE MERCADERES 120, AREQUIPA', 'LIMA - AREQUIPA'], [
            $transporte->getOrigen()->getUbigueo(), $transporte->getOrigen()->getDireccion(),
            $transporte->getDestino()->getUbigueo(), $transporte->getDestino()->getDireccion(), $transporte->getDetalleViaje(),
        ]);
        $this->assertSame([1200.0, 1000.0, 1100.0], [$transporte->getValorReferencial(), $transporte->getValorCargaEfectiva(),
            $transporte->getValorCargaUtil()]);
        $tramo = $transporte->getTramos()[0];
        $this->assertSame(['1', '150101', '040101', 'PANAMERICANA SUR', 950.0, 1050.0], [$tramo->getId(), $tramo->getUbigeoOrigen(),
            $tramo->getUbigeoDestino(), $tramo->getDescripcion(), $tramo->getValorCargaEfectiva(), $tramo->getValorCargaNominal()]);
        $vehiculo = $tramo->getVehiculos()[0];
        $this->assertSame(['T3S3', 30.0, 28.5, 40.0, false], [$vehiculo->getConfiguracion(), $vehiculo->getCargaUtil(),
            $vehiculo->getCargaEfectiva(), $vehiculo->getValorReferencialTm(), $vehiculo->isRetornoVacio()]);
        $this->assertNull($parsed->getDetails()[1]->getTransporteCarga());
    }

    /**
     * La percepción es el cargo con código del catálogo 53, aunque no sea el último cargo.
     */
    public function testPerceptionByCode(): void
    {
        $invoice = $this->create(InvoiceStore::class);
        $invoice->setPerception((new SalePerception())->setCodReg('51')->setPorcentaje(0.02)->setMtoBase(236)->setMto(4.72)->setMtoTotal(240.72));
        $xml = $this->build($invoice);
        $cargo = '<cac:AllowanceCharge><cbc:ChargeIndicator>true</cbc:ChargeIndicator><cbc:AllowanceChargeReasonCode>50</cbc:AllowanceChargeReasonCode>'
            .'<cbc:Amount currencyID="PEN">20.00</cbc:Amount><cbc:BaseAmount currencyID="PEN">200.00</cbc:BaseAmount></cac:AllowanceCharge>';
        $xml = preg_replace('#<cac:TaxTotal>#', $cargo.'<cac:TaxTotal>', $xml, 1);

        /** @var Invoice $parsed */
        $parsed = (new InvoiceParser())->parse($xml);

        $this->assertSame(['51', 4.72, 240.72], [$parsed->getPerception()->getCodReg(), $parsed->getPerception()->getMto(),
            $parsed->getPerception()->getMtoTotal()]);
        $this->assertCount(1, $parsed->getCargos());
        $this->assertSame('50', $parsed->getCargos()[0]->getCodTipo());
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
            ->setCodMedioPago('001')
            ->setCtaBanco('0004-3342343243')
            ->setCodBienDetraccion('014')
            ->setPercent(4)
            ->setMount(37.76);
    }

    private function createTransporteCarga(): TransporteCarga
    {
        return (new TransporteCarga())
            ->setOrigen((new Address())->setUbigueo('150101')->setDireccion('AV. ARGENTINA 2450, LIMA'))
            ->setDestino((new Address())->setUbigueo('040101')->setDireccion('CALLE MERCADERES 120, AREQUIPA'))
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
