<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/10/2017
 * Time: 12:36 PM.
 */

declare(strict_types=1);

namespace Greenter\Validator;

use Greenter\Core\Validator\DocumentValidatorInterface;
use Greenter\Core\Validator\ErrorCodeProviderInterface;
use Greenter\Model\DocumentInterface;
use Greenter\Validator\Metadata\CustomMetadataFactory;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Class SymfonyValidator.
 */
class SymfonyValidator implements DocumentValidatorInterface
{
    private $validator;
    private $factory;

    /**
     * SymfonyValidator constructor.
     *
     * @param ErrorCodeProviderInterface|null $provider
     */
    public function __construct(?ErrorCodeProviderInterface $provider = null)
    {
        $this->factory = new CustomMetadataFactory();
        $builder = Validation::createValidatorBuilder();

        if ($provider) {
            $builder->setTranslator($this->getTranslator($provider));
        }

        $this->validator = $builder
            ->setMetadataFactory($this->factory)
            ->getValidator();

    }

    /**
     * @param DocumentInterface $document
     *
     * @return ConstraintViolationListInterface
     */
    public function validate(DocumentInterface $document): ?object
    {
        return $this->validator->validate($document);
    }

    /**
     * Versión UBL de las reglas de validación, `2.1` por defecto (`2.0` o null para UBL 2.0).
     *
     * @param string|null $version
     */
    public function setVersion(?string $version)
    {
        $this->factory->setVersion($version);
    }

    /**
     * @return ValidatorInterface
     */
    public function getValidator()
    {
        return $this->validator;
    }

    /**
     * @return CustomMetadataFactory
     */
    public function getMetadatFactory()
    {
        return $this->factory;
    }

    private function getTranslator(ErrorCodeProviderInterface $errorProvider)
    {
        $translator = new MessageTranslator($errorProvider);
        $translator->addResource($this->getResources());

        return $translator;
    }

    private function getResources()
    {
        return [
            'G001' => 'El texto no cumple con el formato establecido',
        ];
    }
}
