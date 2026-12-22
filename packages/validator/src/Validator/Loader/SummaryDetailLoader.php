<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 18/07/2017
 * Time: 21:22.
 */

namespace Greenter\Validator\Loader;

use Greenter\Model\Client\Client;
use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class SummaryDetailLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('tipoDoc', [
            new Assert\NotBlank(),
        ]);
        $metadata->addPropertyConstraint('numero', new Assert\NotBlank());
        // El adquirente del resumen sigue sus propias reglas (no las de ClientLoader): todos sus datos son opcionales.
        $metadata->addPropertyConstraint('cliente', new Assert\Callback(static function (?Client $cliente, ExecutionContextInterface $context): void {
            if ($cliente === null) {
                return;
            }
            $validator = $context->getValidator()->inContext($context);
            $validator->atPath('tipoDoc')->validate($cliente->getTipoDoc(), new Assert\Length(max: 1));
            $validator->atPath('numDoc')->validate($cliente->getNumDoc(), new Assert\Length(max: 20));
            $validator->atPath('razonSocial')->validate($cliente->getRazonSocial(), new Assert\Length(min: 3, max: 250));
        }));
        $metadata->addPropertyConstraints('operacion', [
            new Assert\NotBlank(),
        ]);
        $metadata->addPropertyConstraint('docAfectado', new Assert\Valid());
        $metadata->addPropertyConstraint('percepcion', new Assert\Valid());
        $metadata->addPropertyConstraint('gratuitas', new Assert\Valid());
        $metadata->addPropertyConstraints('total', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('igv', [
            new Assert\NotNull(),
        ]);
    }
}
