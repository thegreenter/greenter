<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/08/2017
 * Time: 03:02 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use PHPUnit\Framework\TestCase;

class CePerceptionValidatorTest extends TestCase
{
    use ValidatorTrait;

    public function testValidatePerception()
    {
        $perception = $this->getPerception();
        $validator = $this->getValidator();
        $errors = $validator->validate($perception);

        $this->assertEquals(0, $errors->count());
    }

    public function testValidatePerceptionRedondeoYNombreComercial()
    {
        $doc = $this->getPerception();
        $doc->setRedondeo(-0.5);
        $doc->getCliente()->setNombreComercial('MI TIENDA');

        $this->assertEquals(0, $this->getValidator()->validate($doc)->count());
    }

    public function testValidatePerceptionRedondeoMayorAUno()
    {
        $doc = $this->getPerception();
        $doc->setRedondeo(1.5);

        $errors = $this->getValidator()->validate($doc);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('redondeo', $errors->get(0)->getPropertyPath());
    }

    public function testValidatePerceptionWithIndExcepcional()
    {
        $perception = $this->getPerception();
        $perception->setIndExcepcional('01');
        $validator = $this->getValidator();
        $errors = $validator->validate($perception);

        $this->assertEquals(0, $errors->count());
    }

    public function testValidatePerceptionInvalidIndExcepcional()
    {
        $perception = $this->getPerception();
        $perception->setIndExcepcional('1');
        $validator = $this->getValidator();
        $errors = $validator->validate($perception);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('indExcepcional', $errors->get(0)->getPropertyPath());
    }

    public function testValidatePerceptionSinCobro()
    {
        $perception = $this->getPerception();
        $perception->getItems()[0]->setCobro(null);

        $errors = $this->getValidator()->validate($perception);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('items[0].cobro', $errors->get(0)->getPropertyPath());
    }

    public function testValidatePerceptionNumeroCobroInvalido()
    {
        $perception = $this->getPerception();
        $perception->getItems()[0]->getCobro()->setNumero(0);

        $errors = $this->getValidator()->validate($perception);

        $this->assertEquals(1, $errors->count());
    }

    /**
     * @return Perception
     */
    private function getPerception()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        list($pay, $cambio) = $this->getExtras();
        $perception = new Perception();
        $perception
            ->setSerie('P001')
            ->setCorrelativo('123')
            ->setFechaEmision(new DateTime())
            ->setObservacion('NOTA PRUEBA />')
            ->setEmisor($this->getCompany())
            ->setCliente($client)
            ->setTotalPercibido(10)
            ->setTotalCobrado(210)
            ->setRegimen('01')
            ->setTasa(3);

        $perception->setItems([(new PerceptionDetail())
            ->setTipoDoc('01')
            ->setNumero('F001-1')
            ->setFechaEmision(new DateTime())
            ->setFechaPercepcion(new DateTime())
            ->setMoneda('PEN')
            ->setTotal(200)
            ->setNetoCobrar(200)
            ->setPercibido(5)
            ->setCobro($pay)
            ->setTipoCambio($cambio)]);

        return $perception;
    }

    /**
     * @return array
     */
    private function getExtras()
    {
        $pay = new Payment();
        $pay->setNumero(1)
            ->setMoneda('PEN')
            ->setFecha(new DateTime())
            ->setMonto(100);

        $cambio = new ExchangeRate();
        $cambio->setFecha(new DateTime())
            ->setFactor(1)
            ->setMonedaDestino('PEN')
            ->setMonedaOrigen('PEN');

        return [$pay, $cambio];
    }
}