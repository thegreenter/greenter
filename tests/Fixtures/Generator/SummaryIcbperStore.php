<?php

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Client\Client;

class SummaryIcbperStore implements DocumentGeneratorInterface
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
        $detiail = new SummaryDetail();
        $detiail->setTipoDoc('03')
            ->setNumero('B001-1')
            ->setOperacion('1')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setTotal(11.9)
            ->setTotalGravadas(10)
            ->setTotalInafectas(0)
            ->setTotalExoneradas(0)
            ->setTotalExportacion(0)
            ->setIcbper(0.10)
            ->setIgv(1.8);

        $sum = new Summary();
        $sum->setFechaDocumentos(new DateTime('-1days'))
            ->setFechaEmision(new DateTime('-1days'))
            ->setCorrelativo('002')
            ->setEmisor($this->shared->getCompany())
            ->setItems([$detiail]);

        return $sum;
    }
}
