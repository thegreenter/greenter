<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 21:59
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;

class PerceptionStore implements DocumentGeneratorInterface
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
        $perception = new Perception();
        $perception
            ->setSerie('P001')
            ->setCorrelativo('123')
            ->setFechaEmision(new \DateTime())
            ->setObservacion('NOTA EXTRA')
            ->setEmisor($this->shared->getCompany())
            ->setCliente($this->shared->getClient())
            ->setTotalPercibido(10)
            ->setTotalCobrado(210)
            ->setRegimen('01')
            ->setTasa(2);

        $pay = new Payment();
        $pay->setMoneda('PEN')
            ->setFecha(new \DateTime())
            ->setMonto(100);

        $cambio = new ExchangeRate();
        $cambio->setFecha(new \DateTime())
            ->setFactor(1)
            ->setMonedaDestino('PEN')
            ->setMonedaOrigen('PEN');

        $detail = new PerceptionDetail();
        $detail->setTipoDoc('01')
            ->setNumero('F001-1')
            ->setFechaEmision(new \DateTime())
            ->setFechaPercepcion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(200)
            ->setNetoCobrar(210)
            ->setPercibido(10)
            ->setCobro($pay)
            ->setTipoCambio($cambio);

        $detail2 = new PerceptionDetail();
        $detail2->setTipoDoc('01')
            ->setNumero('F001-2')
            ->setFechaEmision(new \DateTime())
            ->setFechaPercepcion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(20)
            ->setNetoCobrar(21)
            ->setPercibido(1);

        $perception->setItems([$detail, $detail2]);

        return $perception;
    }
}