<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 19/07/2017
 * Time: 04:14 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\PaymentTerms;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;
use Greenter\Model\Sale\Document;
use PHPUnit\Framework\TestCase;

class FeNoteValidatorTest extends TestCase
{
    use ValidatorTrait;

    /**
     * @dataProvider dataDocs
     * @param Note $note
     */
    public function testValidateNote(Note $note)
    {
        $validator = $this->getValidator();

        $errors = $validator->validate($note);

        $this->assertEquals(0, $errors->count());
    }

    public function testValidateNotValidNote()
    {
        $note = $this->getCreditNote();
        $note->setCodMotivo('');
        $note->setMotivo('');

        $validator = $this->getValidator();
        $errors = $validator->validate($note);

        $this->assertEquals(2, $errors->count());
    }

    public function testValidateDocAfectado()
    {
        $note = $this->getCreditNote()->setDocAfectado(null);
        $errors = $this->getValidator()->validate($note);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('docAfectado', $errors->get(0)->getPropertyPath());

        $note->setDocAfectado((new Document())->setTipo('01')->setNumero(''));
        $errors = $this->getValidator()->validate($note);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('docAfectado.numero', $errors->get(0)->getPropertyPath());
    }

    private function getCreditNote(): Note
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        $perc = new SalePerception();
        $perc->setRegimen('01')
            ->setMonto(2)
            ->setBase(3)
            ->setTasa(2)
            ->setTotal(4);

        $note = new Note();
        $note
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-111'))
            ->setCodMotivo('01')
            ->setMotivo('ANULACION DE LA OPERACION')
            ->setTotalGratuitas(1)
            ->setPercepcion($perc)
            ->setTipoDoc('07')
            ->setSerie('FF01')
            ->setCorrelativo('123')
            ->setFechaEmision(new DateTime())
            ->setMoneda('PEN')
            ->setCliente($client)
            ->setTotalGravadas(200)
            ->setTotalImpuestos(18)
            ->setIgv(36)
            ->setTotal(236)
            ->setEmisor($this->getCompany());

        $detail1 = new SaleDetail();
        $detail1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 2')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18)
            ->setIgv(18)
            ->setTotalImpuestos(18)
            ->setAfectacionIgv('10')
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(56);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON N SOLES');

        $note->setItems([$detail1])
            ->setLeyendas([$legend]);

        return $note;
    }

    private function getCreditNotePagoCredito(): Note
    {
        $noteBase = $this->getCreditNote();

        return $noteBase
            ->setFormaPago(
                (new PaymentTerms())
                ->setTipo('Credito')
                ->setMonto(100)
            )
            ->setCuotas([
                (new Cuota())
                ->setMonto(100)
                ->setFechaPago(new DateTime('2021-02-17 00:00:00-05:00'))
            ]);
    }

    public function dataDocs()
    {
        return [
            [$this->getCreditNote()],
            [$this->getCreditNotePagoCredito()],
        ];
    }
}
