<?php

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;

class InvoicePagoCreditoStore implements DocumentGeneratorInterface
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
            ->setFechaEmision(new DateTime('2021-02-06 17:11:20-05:00'))
            ->setFormaPago(new FormaPagoCredito(236))
            ->setCuotas([
                (new Cuota())
                    ->setMonto(100.13)
                    ->setFechaPago(new DateTime('2021-02-13 00:00:00-05:00')),
                (new Cuota())
                    ->setMonto(135.87)
                    ->setFechaPago(new DateTime('2021-02-20 00:00:00-05:00'))
            ])
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setValorVenta(200)
            ->setPrecioVenta(236)
            ->setTotal(236);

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

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON 00/100 SOLES');

        $invoice->setItems([$detail1])
            ->setLeyendas([$legend]);

        return $invoice;
    }
}
