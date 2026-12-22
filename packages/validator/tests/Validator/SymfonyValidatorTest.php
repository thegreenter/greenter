<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/10/2017
 * Time: 12:50 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Validator\SymfonyValidator;
use PHPUnit\Framework\TestCase;

/**
 * Class SymfonyValidatorTest
 * @package Tests\Greenter\Validator
 */
class SymfonyValidatorTest extends TestCase
{
    public function testNotValidReversion()
    {
        $reversion = $this->getReversion();
        $reversion->setCorrelativo('123421');
        $validator = new SymfonyValidator();
        $errors = $validator->validate($reversion);

        $this->assertEquals(1, count($errors));
    }

    /**
     * @return Company
     */
    private function getCompany()
    {
        $company = new Company();
        $address = new Address();
        $address->setUbigeo('150101')
            ->setDepartamento('LIMA')
            ->setProvincia('LIMA')
            ->setUrbanizacion('NINGUNA')
            ->setPais('PE')
            ->setDistrito('LIMA')
            ->setDireccion('AV LS');
        $company->setRuc('20000000001')
            ->setRazonSocial('EMPRESA SAC')
            ->setNombreComercial('EMPRESA')
            ->setDomicilio($address);

        return $company;
    }

    /**
     * @return Reversion
     */
    private function getReversion()
    {
        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('02132132')
            ->setMotivo('ERROR DE SISTEMA');

        $detial2 = new VoidedDetail();
        $detial2->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setMotivo('ERROR DE RUC');

        $reversion = new Reversion();
        $reversion->setCorrelativo('001')
            ->setFechaDocumentos(new \DateTime())
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->getCompany())
            ->setItems([$detial1, $detial2]);

        return $reversion;
    }
}
