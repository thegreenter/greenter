<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 21:59
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Document;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryGratuitas;
use Greenter\Model\Summary\SummaryPerception;
use Greenter\Model\Client\Client;

class SummaryStore implements DocumentGeneratorInterface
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
        $detiail1 = new SummaryDetail();
        $detiail1->setTipoDoc('03')
            ->setNumero('B001-1')
            ->setOperacion('3')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setTotal(100)
            ->setTotalGravadas(20.555)
            ->setTotalInafectas(24.4)
            ->setTotalExoneradas(50)
            ->setTotalExportacion(10)
            ->setOtrosCargos(21)
            ->setPorcentajeIgv(18.0)
            ->setIgv(3.6);

        $detiail2 = new SummaryDetail();
        $detiail2->setTipoDoc('07')
            ->setNumero('B001-4')
            ->setDocAfectado((new Document())
                ->setTipo('03')
                ->setNumero('0001-122'))
            ->setOperacion('1')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setTotal(200)
            ->setTotalGravadas(40)
            ->setTotalExoneradas(30)
            ->setTotalInafectas(120)
            ->setGratuitas((new SummaryGratuitas())
                ->setGravadas(10))
            ->setIgv(7.2)
            ->setPorcentajeIgv(18.0)
            ->setIsc(2.8);

        $detiail3 = new SummaryDetail();
        $detiail3->setTipoDoc('03')
            ->setNumero('B001-2')
            ->setOperacion('1')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setPercepcion((new SummaryPerception())
                ->setRegimen('01')
                ->setTasa(2.00)
                ->setBase(100.00)
                ->setMonto(2.00)
                ->setTotal(102.00))
            ->setTotal(100)
            ->setTotalGravadas(20.555)
            ->setTotalInafectas(24.4)
            ->setTotalExoneradas(50)
            ->setOtrosCargos(21)
            ->setIgv(3.6)
            ->setPorcentajeIgv(18.0);

        $detiail4 = new SummaryDetail();
        $detiail4->setTipoDoc('03')
            ->setNumero('B001-3')
            ->setOperacion('1')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('00000000'))
            ->setTotal(104)
            ->setTotalGravadas(100)
            ->setIvap(4);

        $sum = new Summary();
        $sum->setFechaDocumentos(new DateTime('-1days'))
            ->setFechaEmision(new DateTime('-1days'))
            ->setCorrelativo('001')
            ->setEmisor($this->shared->getCompany())
            ->setItems([$detiail1, $detiail2, $detiail3]);

        return $sum;
    }
}