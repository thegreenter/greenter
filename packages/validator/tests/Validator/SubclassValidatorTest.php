<?php

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Sale\Invoice;
use Greenter\Validator\Metadata\CustomMetadataFactory;
use Greenter\Validator\SymfonyValidator;
use PHPUnit\Framework\TestCase;

class SubclassValidatorTest extends TestCase
{
    public function testSubclassUsesParentConstraints(): void
    {
        $validator = new SymfonyValidator();

        $invoice = new CustomInvoice();
        $errors = $validator->validate($invoice);
        $expected = $validator->validate(new Invoice());

        $this->assertGreaterThan(0, count($errors));
        $this->assertCount(count($expected), $errors);
    }

    public function testMetadataIsReused(): void
    {
        $factory = new CustomMetadataFactory();

        $metadata = $factory->getMetadataFor(new Invoice());
        $this->assertSame($metadata, $factory->getMetadataFor(Invoice::class));
        $this->assertTrue($factory->hasMetadataFor(CustomInvoice::class));
        $this->assertSame(CustomInvoice::class, $factory->getMetadataFor(new CustomInvoice())->getClassName());
    }

    public function testClassWithoutLoader(): void
    {
        $factory = new CustomMetadataFactory();

        $this->assertFalse($factory->hasMetadataFor('Tests\\Greenter\\Validator\\NoExiste'));
        $this->assertFalse($factory->hasMetadataFor(new \stdClass()));
    }
}

class CustomInvoice extends Invoice
{
}
