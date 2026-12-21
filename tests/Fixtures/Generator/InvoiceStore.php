<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 21:44
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\Company\Address;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;

class InvoiceStore implements DocumentGeneratorInterface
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
        $perc = new SalePerception();
        $perc->setRegimen('01') // 51 on UBL2.1 - Catalog 53
        ->setMonto(2)
            ->setTasa(2.00)
            ->setBase(3)
            ->setTotal(4);

        $invoice = new Invoice();
        $invoice->setAnticipos([
            (new Prepayment())
                ->setNumDoc('0001-211')
                ->setTipoDoc('01')
                ->setTotal(100),
            (new Prepayment())
                ->setNumDoc('0001-213')
                ->setTipoDoc('01')
                ->setTotal(120),
        ]);
        $invoice
            ->setFechaVencimiento(new DateTime())
            ->setOrdenCompra('0000123232')
            ->setTotalAnticipos(120.24)
            ->setTotalGratuitas(12)
            ->setOtrosDescuentos(24)
            ->setPercepcion($perc)
            ->setEmisor($this->shared->getCompany())
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('123')
            ->setFechaEmision(new DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setVendedor($this->shared->getSeller())
            ->setTotalGravadas(200)
            ->setTotalExoneradas(0)
            ->setTotalInafectas(0)
            ->setIgv(36)
            ->setTotalImpuestos(38)
            ->setIsc(2)
            ->setValorVenta(200)
            ->setPrecioVenta(236)
            ->setTotal(236)
            ->setGuias([(new Document())
                ->setTipo('09')
                ->setNumero('T001-213'),
                (new Document())
                    ->setTipo('09')
                    ->setNumero('001-442'),
            ])->setDireccionEntrega((new Address())
                ->setUbigeo('150101')
                ->setDistrito('LIMA')
                ->setProvincia('LIMA')
                ->setDepartamento('LIMA')
                ->setUrbanizacion('ASINC')
                ->setDireccion('ALGARROBOS 1650'));

        $detail1 = new SaleDetail();
        $detail1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PRODUCTO 1')
            ->setBaseIgv(100.00)
            ->setPorcentajeIgv(18.0)
            ->setIgv(18)
            ->setBaseIsc(10)
            ->setPorcentajeIsc(0.50)
            ->setIsc(3)
            ->setSistemaIsc('03')
            ->setTotalImpuestos(21)
            ->setValorGratuito(12)
            ->setAfectacionIgv('10')
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(56);

        $detail2 = new SaleDetail();
        $detail2->setCodigo('C21')
            ->setUnidad('ZZ')
            ->setCantidad(2)
            ->setDescripcion('PRODUCTO ÁÍ 2')
            ->setDescuentos([
                (new Charge())
                    ->setCodigo('00')
                    ->setFactor(5.00)
                    ->setBase(100)
                    ->setMonto(5)
            ])
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18.0)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(10)
            ->setValorGratuito(2)
            ->setPrecioUnitario(0);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON 00/100 SOLES');

        $legend2 = new Legend();
        $legend2->setCodigo('1002')
            ->setValor('TRANSFERENCIA GRATUITA DE UN BIEN Y/O SERVICIO PRESTADO GRATUITAMENTE');

        $legend3 = new Legend();
        $legend3->setCodigo('2000')
            ->setValor('COMPROBANTE DE PERCEPCION');

        $invoice->setItems([$detail1, $detail2])
            ->setLeyendas([$legend, $legend2, $legend3]);

        return $invoice;
    }
}