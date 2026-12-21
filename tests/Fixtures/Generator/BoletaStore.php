<?php

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;

class BoletaStore implements DocumentGeneratorInterface
{
    /**
     * @var SharedStore
     */
    private $shared;

    public function __construct(SharedStore $shared)
    {
        $this->shared = $shared;
    }

    /**
     * @inheritDoc
     */
    public function create(): ?DocumentInterface
    {
        $invoice = new Invoice();
        $invoice
            ->setTipoOperacion('0101')
            ->setTipoDoc('03')
            ->setSerie('B001')
            ->setCorrelativo('1')
            ->setFechaEmision(new DateTime())
            ->setMoneda('PEN')
            ->setEmisor($this->shared->getCompany())
            ->setCliente($this->shared->getClientPerson())
            ->setTotalGravadas(100)
            ->setIgv(18)
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setPrecioVenta(118)
            ->setTotal(118)
        ;

        $item1 = new SaleDetail();
        $item1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(59);

        $legend = (new Legend())
            ->setCodigo('1000')
            ->setValor('SON CIENTO DIECIOCHO CON 00/100 SOLES');

        return $invoice
            ->setItems([$item1])
            ->setLeyendas([$legend]);
    }
}