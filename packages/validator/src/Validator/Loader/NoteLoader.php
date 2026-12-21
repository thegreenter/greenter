<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 18/07/2017
 * Time: 22:27.
 */

declare(strict_types=1);

namespace Greenter\Validator\Loader;

use Greenter\Model\Sale\Document;
use Greenter\Validator\Metadata\LoaderMetadataInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class NoteLoader implements LoaderMetadataInterface
{
    public function load(ClassMetadata $metadata)
    {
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
        $metadata->addPropertyConstraint('codMotivo', new Assert\NotBlank());
        $metadata->addPropertyConstraints('docAfectado', [
            new Assert\NotNull(),
            new Assert\Valid(),
            new Assert\Callback(static function (?Document $doc, ExecutionContextInterface $context): void {
                if ($doc === null) {
                    return;
                }
                $validator = $context->getValidator()->inContext($context);
                $validator->atPath('tipo')->validate($doc->getTipo(), new Assert\NotBlank());
                $validator->atPath('numero')->validate($doc->getNumero(), new Assert\NotBlank());
            }),
        ]);
        $metadata->addPropertyConstraints('motivo', [
            new Assert\NotBlank(),
            new Assert\Length(max: 500),
        ]);
        $metadata->addPropertyConstraints('totalImpuestos', [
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
        $metadata->addPropertyConstraint('formaPago', new Assert\Valid());
        $metadata->addPropertyConstraint('cuotas', new Assert\Valid());
        $metadata->addPropertyConstraint('items', new Assert\Valid());
        $metadata->addPropertyConstraint('leyendas', new Assert\Valid());
        $metadata->addPropertyConstraint('guias', new Assert\Valid());
        $metadata->addPropertyConstraint('docsRelacionados', new Assert\Valid());
        $metadata->addPropertyConstraint('percepcion', new Assert\Valid());
    }
}
