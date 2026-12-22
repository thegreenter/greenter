<?php

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;

class InvoiceIvapStore implements DocumentGeneratorInterface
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
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('123')
            ->setEmisor($this->shared->getCompany())
            ->setFechaEmision(new DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200)
            ->setIgv(36)
            ->setBaseIvap(200)
            ->setIvap(8)
            ->setTotalImpuestos(44)
            ->setValorVenta(400)
            ->setPrecioVenta(444)
            ->setTotal(444);

        $detail1 = new SaleDetail();
        $detail1->setCodigo('P001')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PRODUCTO 1')
            ->setBaseIgv(200.00)
            ->setPorcentajeIgv(18.0)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setAfectacionIgv('10')
            ->setValorVenta(200)
            ->setValorUnitario(100)
            ->setPrecioUnitario(118);

        $arroz = new SaleDetail();
        $arroz->setCodigo('P002')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('ARROZ PILADO')
            ->setBaseIgv(200.00)
            ->setPorcentajeIgv(4.0)
            ->setIgv(8)
            ->setTotalImpuestos(8)
            ->setAfectacionIgv('17') // IVAP
            ->setValorVenta(200)
            ->setValorUnitario(100)
            ->setPrecioUnitario(118);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON CUATROCIENTOS CUARENTA Y CUATRO CON 00/100 SOLES');

        $invoice->setItems([$detail1])
            ->setLeyendas([$legend]);

        return $invoice;
    }
}