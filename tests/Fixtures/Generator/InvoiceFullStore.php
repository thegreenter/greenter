<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 22:11
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\PaymentTerms;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;

class InvoiceFullStore implements DocumentGeneratorInterface
{
    /**
     * @var SharedStore
     */
    private $shared;

    public function __construct(SharedStore $shared)
    {
        $this->shared = $shared;
    }

    public function create(): ?DocumentInterface
    {
        $invoice = new Invoice();
        $invoice
            ->setFechaVencimiento(new DateTime())
            ->setTotalGratuitas(12)
            ->setOtrosDescuentos(24)
            ->setTipoOperacion('2')
            ->setPercepcion(
                (new SalePerception())
                ->setRegimen('01')
                ->setTasa(2.00)
                ->setMonto(2)
                ->setBase(3)
                ->setTotal(4)
            )->setOrdenCompra('001-12112')
            ->setDetraccion(
                (new Detraction())
                ->setMonto(2228.3)
                ->setPorcentaje(9)
            )->setAnticipos([(new Prepayment())
                ->setTotal(100)
                ->setTipoDoc('02')
                ->setNumDoc('F001-21'),
                (new Prepayment())->setTotal(200)
                    ->setTipoDoc('02')
                    ->setNumDoc('F001-23')
            ])->setTotalAnticipos(300)
            ->setDocsRelacionados([(new Document())
                ->setTipo('01')
                ->setNumero('F001-123')
            ])
            ->setGuias([(new Document())
                ->setTipo('09')
                ->setNumero('T001-1')
            ])
            ->setCargos([
                (new Charge())
                ->setCodigo('04') // catalog. 53
                ->setFactor(1.00001)
                ->setMonto(100) // anticipo
                ->setBase(100)
            ])
            ->setDescuentos([
                (new Charge())
                    ->setCodigo('00') // Catalog. 53
                    ->setBase(200)
                    ->setFactor(0.00006)
                    ->setMonto(20)
            ])
            ->setFormaPago(
                (new PaymentTerms())
                    ->setTipo('Credito')
                    ->setMonto(123.122)
                    ->setMoneda('PEN')
            )
            ->setCuotas([
                (new Cuota())
                    ->setMonto(23.23)
                    ->setFechaPago(new DateTime('2021-02-07 00:00:00-05:00'))
                    ->setMoneda('PEN')
            ])
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('123')
            ->setFechaEmision(new DateTime())
            ->setMoneda('PEN')
            ->setObservacion('FACTURA DE PRUEBA')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200)
            ->setTotalExoneradas(0)
            ->setTotalInafectas(0)
            ->setTotalExportacion(0)
            ->setBaseIsc(24)
            ->setBaseOtros(16)
            ->setIgv(36)
            ->setIgvGratuitas(0)
            ->setIsc(2)
            ->setOtrosCargos(12)
            ->setOtrosTributos(1)
            ->setTotalImpuestos(39)
            ->setValorVenta(200)
            ->setPrecioVenta(236)
            ->setRedondeo(0.02)
            ->setTotal(236)
            ->setEmisor($this->shared->getCompany())
            ->setItems([
                (new SaleDetail())
                ->setCodigo('C023')
                ->setUnidad('NIU')
                ->setCantidad(2)
                ->setDescripcion('PROD 1')
                ->setBaseIgv(100)
                ->setPorcentajeIgv(18.0)
                ->setIgv(18)
                ->setBaseIsc(60)
                ->setPorcentajeIsc(0.50)
                ->setIsc(3)
                ->setSistemaIsc('3')
                ->setAfectacionIgv('10')
                ->setTotalImpuestos(21)
                ->setValorVenta(100)
                ->setValorUnitario(50.44556677881233)
                ->setPrecioUnitario(56.3215)
                ,
                (new SaleDetail())
                    ->setCodigo('C02')
                    ->setCodSunat('001')
                    ->setGtin('123456789')
                    ->setUnidad('NIU')
                    ->setCantidad(2)
                    ->setDescripcion('PROD 2')
                    ->setCargos([
                        (new Charge())
                            ->setCodigo('01')
                            ->setFactor(5.00)
                            ->setBase(100)
                            ->setMonto(5)
                    ])
                    ->setDescuentos([
                        (new Charge())
                            ->setCodigo('00')
                            ->setFactor(5.00)
                            ->setBase(100)
                            ->setMonto(5)
                    ])
                    ->setBaseIgv(100)
                    ->setPorcentajeIgv(18)
                    ->setIgv(18)
                    ->setBaseOtros(10)
                    ->setPorcentajeOtros(100)
                    ->setOtrosTributos(10)
                    ->setTotalImpuestos(28)
                    ->setAfectacionIgv('10')
                    ->setValorVenta(100)
                    ->setValorGratuito(2.32)
                    ->setValorUnitario(50.777777)
                    ->setAtributos([
                        (new DetailAttribute())
                        ->setCodigo('5010')
                        ->setNombre('Numero de Placa')
                        ->setValor('ABI-453')
                        ,
                        (new DetailAttribute())
                        ->setCodigo('4005')
                        ->setNombre('Número de Días de Permanencia')
                        ->setDuracion(5)
                        ,
                        (new DetailAttribute())
                        ->setCodigo('7014')
                        ->setNombre('Fecha de inicio/término de vigencia de cobertura')
                        ->setFechaInicio(new DateTime())
                        ->setFechaFin(new DateTime('+365 days'))
                    ])
            ])->setLeyendas([
                (new Legend())
                    ->setCodigo('1000')
                    ->setValor('SON N CON 00/100 SOLES')
            ]);

        return $invoice;
    }
}
