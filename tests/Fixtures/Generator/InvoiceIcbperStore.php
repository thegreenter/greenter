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

class InvoiceIcbperStore implements DocumentGeneratorInterface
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
            ->setCorrelativo('124')
            ->setEmisor($this->shared->getCompany())
            ->setFechaEmision(new DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200.20)
            ->setIgv(36.04)
            ->setIcbper(0.40)
            ->setTotalImpuestos(36.44)
            ->setValorVenta(200.20)
            ->setPrecioVenta(236.64)
            ->setTotal(236.64);

        $detail = new SaleDetail();
        $detail
            ->setCodigo('P001')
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

        $detailBolsa = new SaleDetail();
        $detailBolsa
            ->setCodigo('P002')
            ->setUnidad('NIU')
            ->setCantidad(4)
            ->setDescripcion('BOLSA DE PLASTICO')
            ->setValorUnitario(0.05)
            ->setPrecioUnitario(0.059)
            ->setValorVenta(0.20)
            ->setAfectacionIgv('10')
            ->setBaseIgv(0.20)
            ->setPorcentajeIgv(18.0)
            ->setIgv(0.04)
            ->setTotalImpuestos(0.44)
            ->setIcbper(0.40) // (cantidad)*(factor ICBPER)
            ->setFactorIcbper(0.10)
        ;

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON 64/100 SOLES');

        $invoice->setItems([$detail, $detailBolsa])
            ->setLeyendas([$legend]);

        return $invoice;
    }
}
