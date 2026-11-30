<?php

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Core\Validator\DocumentValidatorInterface;
use Greenter\Validator\SymfonyValidator;

trait Validator21Trait
{
    /**
     * @return DocumentValidatorInterface
     */
    private function getValidator()
    {
        // Sin setVersion(): las reglas de UBL 2.1 son las de por defecto.
        return new SymfonyValidator();
    }

    /**
     * @return Company
     */
    private function getCompany()
    {
        $company = new Company();
        $address = new Address();
        $address->setUbigueo('150101')
            ->setDepartamento('LIMA')
            ->setProvincia('LIMA')
            ->setDistrito('LIMA')
            ->setDireccion('AV GS')
            ->setCodLocal('00001');
        $company->setRuc('20000000001')
            ->setRazonSocial('EMPRESA SAC')
            ->setNombreComercial('EMPRESA')
            ->setAddress($address);

        return $company;
    }
}