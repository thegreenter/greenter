<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 21:56
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use DateTime;
use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;

class NoteStore implements DocumentGeneratorInterface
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
        $note = new Note();
        $note
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-111'))
            ->setCodMotivo('07')
            ->setMotivo('DEVOLUCION POR ITEM')
            ->setTipoDoc('07')
            ->setSerie('FF01')
            ->setFechaEmision(new DateTime())
            ->setCorrelativo('123')
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200)
            ->setTotalExoneradas(0)
            ->setTotalInafectas(0)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setValorVenta(200)
            ->setPrecioVenta(236)
            ->setTotal(236)
            ->setEmisor($this->shared->getCompany())
            ->setFormaPago(new FormaPagoContado())
            ->setGuias([(new Document())
                ->setTipo('09')
                ->setNumero('T001-213')
            ]);

        $detail1 = new SaleDetail();
        $detail1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100.00)
            ->setPorcentajeIgv(18.0)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50.2211133332222)
            ->setPrecioUnitario(56);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON 00/100 SOLES');

        $note->setItems([$detail1])
            ->setLeyendas([$legend]);

        return $note;
    }
}
