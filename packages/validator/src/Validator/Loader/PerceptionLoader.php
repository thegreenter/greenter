<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 11:43 AM.
 */

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class PerceptionLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('serie', [
            new Assert\NotBlank(),
            new Assert\Length(max: 4),
        ]);
        $metadata->addPropertyConstraints('correlativo', [
            new Assert\NotBlank(),
            new Assert\Length(max: 8),
        ]);
        $metadata->addPropertyConstraints('fechaEmision', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('emisor', [
            new Assert\NotNull(),
            new Assert\Valid(),
        ]);
        $metadata->addPropertyConstraints('cliente', [
            new Assert\NotNull(),
            new Assert\Valid(),
        ]);
        $metadata->addPropertyConstraints('regimen', [
            new Assert\NotBlank(),
            new Assert\Length(min: 2, max: 2),
        ]);
        $metadata->addPropertyConstraint('tasa', new Assert\NotNull());
        $metadata->addPropertyConstraint('totalPercibido', new Assert\NotNull());
        $metadata->addPropertyConstraint('totalCobrado', new Assert\NotNull());
        $metadata->addPropertyConstraint('observacion', new Assert\Length(max: 250));
        $metadata->addPropertyConstraint('redondeo', new Assert\Range(min: -1, max: 1));
        $metadata->addPropertyConstraint('indExcepcional', new Assert\Length(min: 2, max: 2));
        $metadata->addPropertyConstraints('items', [
            new Assert\NotBlank(),
            new Assert\Valid(),
        ]);
    }
}
