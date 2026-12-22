<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 09/08/2017
 * Time: 20:19
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;
use PHPUnit\Framework\TestCase;

class CeReversionValidatorTest extends TestCase
{
    use ValidatorTrait;

    public function testValidateReversion()
    {
        $reversion = $this->getReversion();
        $validator = $this->getValidator();
        $errors = $validator->validate($reversion);

        $this->assertEquals(0, count($errors));
    }

    public function testNotValidateReversion()
    {
        $reversion = $this->getReversion();
        $reversion->setCorrelativo('123234');
        $validator = $this->getValidator();
        $errors = $validator->validate($reversion);

        $this->assertEquals(1, count($errors));
    }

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