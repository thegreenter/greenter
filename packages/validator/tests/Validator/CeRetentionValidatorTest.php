<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/08/2017
 * Time: 01:42 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Client\Client;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;
use PHPUnit\Framework\TestCase;

class CeRetentionValidatorTest extends TestCase
{
    use ValidatorTrait;

    public function testValidateRetention()
    {
        $retention = $this->getRetention();
        $validator = $this->getValidator();
        $errors = $validator->validate($retention);

        $this->assertEquals(0,$errors->count());
    }

    public function testValidateRetentionRedondeoYNombreComercial()
    {
        $doc = $this->getRetention();
        $doc->setRedondeo(-0.5);
        $doc->getProveedor()->setNombreComercial('MI TIENDA');

        $this->assertEquals(0, $this->getValidator()->validate($doc)->count());
    }

    public function testValidateRetentionRedondeoMayorAUno()
    {
        $doc = $this->getRetention();
        $doc->setRedondeo(1.5);

        $errors = $this->getValidator()->validate($doc);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('redondeo', $errors->get(0)->getPropertyPath());
    }

    public function testValidateRetentionSinPago()
    {
        $retention = $this->getRetention();
        $retention->getItems()[0]->setPago(null);

        $errors = $this->getValidator()->validate($retention);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('items[0].pago', $errors->get(0)->getPropertyPath());
    }

    public function testValidateRetentionNumeroPagoInvalido()
    {
        $retention = $this->getRetention();
        $retention->getItems()[0]->getPago()->setNumero(0);

        $errors = $this->getValidator()->validate($retention);

        $this->assertEquals(1, $errors->count());
    }

    /**
     * @return Retention
     */
    private function getRetention()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        list($pay, $cambio) = $this->getExtras();
        $retention = new Retention();
        $retention
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->getCompany())
            ->setProveedor($client)
            ->setObservacion('NOTA /><!-- HI -->')
            ->setTotalRetenido(10)
            ->setTotalPagado(210)
            ->setRegimen('01')
            ->setTasa(3);

        $detail = new RetentionDetail();
        $detail->setTipoDoc('01')
            ->setNumero('F001-1')
            ->setFechaEmision(new \DateTime())
            ->setFechaRetencion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(200)
            ->setNetoPagar(200)
            ->setRetenido(5)
            ->setPago($pay)
            ->setTipoCambio($cambio);

        $retention->setItems([$detail]);

        return $retention;
    }

    /**
     * @return array
     */
    private function getExtras()
    {
        $pay = new Payment();
        $pay->setNumero(1)
            ->setMoneda('PEN')
            ->setFecha(new \DateTime())
            ->setMonto(100);

        $cambio = new ExchangeRate();
        $cambio->setFecha(new \DateTime())
            ->setFactor(1)
            ->setMonedaDestino('PEN')
            ->setMonedaOrigen('PEN');

        return [$pay, $cambio];
    }
}