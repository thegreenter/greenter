<?php

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class ChargeLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('factor', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('monto', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('base', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraint('codigo', new Assert\NotBlank());
    }
}
