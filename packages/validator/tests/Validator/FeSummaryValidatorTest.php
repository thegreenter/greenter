<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 04/10/2017
 * Time: 12:44 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Sale\Document;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryGratuitas;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryPerception;
use PHPUnit\Framework\TestCase;
use Greenter\Model\Client\Client;

class FeSummaryValidatorTest extends TestCase
{
    use ValidatorTrait;

    public function testValidateSummary()
    {
        $summary = $this->getSummary();
        $validator = $this->getValidator();
        $errors = $validator->validate($summary);

        $this->assertEquals(0, count($errors));
    }

    public function testNotValidateSummary()
    {
        $summary = $this->getSummary();
        $det = $summary->getItems()[0];
        $det->setTipoDoc('22');
        $det->getCliente()->setTipoDoc('33');

        $validator = $this->getValidator();
        $errors = $validator->validate($summary);

        $this->assertEquals(1, count($errors));
    }

    public function testValidateSummarySinCliente()
    {
        $summary = $this->getSummary();
        $summary->getItems()[0]->setCliente(null);

        $this->assertEquals(0, count($this->getValidator()->validate($summary)));
    }

    public function testValidateSummaryClienteRazonSocial()
    {
        $summary = $this->getSummary();
        $summary->getItems()[0]->getCliente()->setRazonSocial('JUAN PEREZ');

        $this->assertEquals(0, count($this->getValidator()->validate($summary)));

        $summary->getItems()[0]->getCliente()->setRazonSocial('JP');
        $errors = $this->getValidator()->validate($summary);

        $this->assertEquals(1, count($errors));
        $this->assertStringContainsString('cliente.razonSocial', $errors->get(0)->getPropertyPath());
    }

    public function testValidateSummaryGratuitas()
    {
        $summary = $this->getSummary();
        $gratuitas = (new SummaryGratuitas())->setGravadas(100)->setIgv(18);
        $summary->getItems()[0]->setGratuitas($gratuitas);

        $this->assertEquals(0, count($this->getValidator()->validate($summary)));

        $gratuitas->setExoneradas(-1);
        $errors = $this->getValidator()->validate($summary);

        $this->assertEquals(1, count($errors));
        $this->assertStringContainsString('gratuitas.exoneradas', $errors->get(0)->getPropertyPath());
    }

    private function getSummary()
    {
        $detiail1 = new SummaryDetail();
        $detiail1->setTipoDoc('07')
            ->setNumero('B001-12')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('44556677'))
            ->setOperacion('1')
            ->setDocAfectado((new Document())
                ->setTipo('03')
                ->setNumero('B001-1'))
            ->setTotal(100)
            ->setTotalGravadas(20.555)
            ->setTotalInafectas(24.4)
            ->setTotalExoneradas(50)
            ->setOtrosTributos(12.32)
            ->setOtrosCargos(5)
            ->setIgv(3.6)
            ->setIsc(0);

        $detiail2 = new SummaryDetail();
        $detiail2->setTipoDoc('03')
            ->setNumero('B001-22')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('22334455'))
            ->setPercepcion((new SummaryPerception())
            ->setRegimen('01')
            ->setTasa(2.00)
            ->setMonto(4)
            ->setBase(200)
            ->setTotal(204))
            ->setOperacion('1')
            ->setTotal(800)
            ->setTotalGravadas(40)
            ->setTotalExoneradas(30)
            ->setTotalInafectas(120)
            ->setIgv(0)
            ->setIsc(2.8);

        $sum = new Summary();
        $sum->setFechaDocumentos(new \DateTime())
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->getCompany())
            ->setCorrelativo('001')
            ->setItems([$detiail1, $detiail2]);

        return $sum;
    }
}