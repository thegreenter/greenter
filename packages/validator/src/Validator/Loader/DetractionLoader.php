<?php

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class DetractionLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('porcentaje', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('monto', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraint('medioPago', new Assert\NotBlank());
        $metadata->addPropertyConstraint('cuenta', new Assert\NotBlank());
        $metadata->addPropertyConstraint('codBien', new Assert\NotBlank());
    }
}
