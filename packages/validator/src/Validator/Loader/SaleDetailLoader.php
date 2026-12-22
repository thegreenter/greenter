<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 17/07/2017
 * Time: 10:38 AM.
 */

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class SaleDetailLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
        $metadata->addPropertyConstraints('unidad', [
            new Assert\NotBlank(),
        ]);
        $metadata->addPropertyConstraints('descripcion', [
            new Assert\NotBlank(),
            new Assert\Length(max: 500),
        ]);
        $metadata->addPropertyConstraint('cantidad', new Assert\NotBlank());
        $metadata->addPropertyConstraint('codigo', new Assert\Length(max: 30));
        $metadata->addPropertyConstraint('codSunat', new Assert\Length(max: 8));
        $metadata->addPropertyConstraint('gtin', new Assert\Length(max: 14));
        $metadata->addPropertyConstraints('valorUnitario', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('valorVenta', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('totalImpuestos', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraint('afectacionIgv', new Assert\NotBlank());
        $metadata->addPropertyConstraints('igv', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('baseIgv', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraints('porcentajeIgv', [
            new Assert\NotNull(),
        ]);
        $metadata->addPropertyConstraint('cargos', new Assert\Valid());
        $metadata->addPropertyConstraint('descuentos', new Assert\Valid());
        $metadata->addPropertyConstraint('atributos', new Assert\Valid());
    }
}
