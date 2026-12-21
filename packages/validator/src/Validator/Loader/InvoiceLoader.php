<?php

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class InvoiceLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('tipoOperacion', [
            new Assert\NotBlank(),
        ]);
        $metadata->addPropertyConstraints('tipoDoc', [
            new Assert\NotBlank(),
        ]);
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
        $metadata->addPropertyConstraints('moneda', [
            new Assert\NotBlank(),
        ]);
        $metadata->addPropertyConstraints('totalImpuestos', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('valorVenta', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('total', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('cliente', [
            new Assert\NotNull(),
            new Assert\Valid(),
        ]);
        $metadata->addPropertyConstraints('emisor', [
            new Assert\NotNull(),
            new Assert\Valid(),
        ]);
        $metadata->addPropertyConstraints('formaPago', [
            new Assert\NotNull(),
            new Assert\Valid(),
        ]);
        $metadata->addPropertyConstraint('cuotas', new Assert\Valid());
        $metadata->addPropertyConstraint('vendedor', new Assert\Valid());
        $metadata->addPropertyConstraint('items', new Assert\Valid());
        $metadata->addPropertyConstraint('leyendas', new Assert\Valid());
        $metadata->addPropertyConstraint('guias', new Assert\Valid());
        $metadata->addPropertyConstraint('anticipos', new Assert\Valid());
        $metadata->addPropertyConstraint('detraccion', new Assert\Valid());
        $metadata->addPropertyConstraint('docsRelacionados', new Assert\Valid());
        $metadata->addPropertyConstraint('percepcion', new Assert\Valid());
        $metadata->addPropertyConstraint('cargos', new Assert\Valid());
        $metadata->addPropertyConstraint('descuentos', new Assert\Valid());
    }
}
