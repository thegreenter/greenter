<?php

declare(strict_types=1);

namespace Tests\Greenter\Model;

use Greenter\Model\Company\Address;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use DateTimeImmutable;
use DateTimeInterface;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Propiedades tipadas de los modelos: se pueden leer sin asignar y conservan sus valores por defecto.
 */
class TypedPropertiesTest extends TestCase
{
    /**
     * Getters calculados a partir de otros datos (empresa, fechas).
     */
    private const DERIVED_GETTERS = ['getName', 'getXmlId'];

    /**
     * @dataProvider modelProvider
     */
    public function testGettersWithoutValues(string $class): void
    {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        $model = $constructor && $constructor->getNumberOfRequiredParameters() > 0
            ? $reflection->newInstanceWithoutConstructor()
            : $reflection->newInstance();

        foreach ($reflection->getProperties() as $property) {
            $this->assertInstanceOf(ReflectionNamedType::class, $property->getType(), $class.'::$'.$property->getName());
        }
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getNumberOfRequiredParameters() > 0
                || !preg_match('/^(get|is)/', $method->getName())
                || in_array($method->getName(), self::DERIVED_GETTERS, true)) {
                continue;
            }
            $method->invoke($model);
        }
        $this->addToAssertionCount(1);
    }

    public function testDefaults(): void
    {
        $this->assertSame('PE', (new Address())->getCodigoPais());
        $this->assertSame('0000', (new Address())->getCodLocal());
        $this->assertSame('2.1', (new Invoice())->getUblVersion());
        $this->assertSame('2.1', (new Note())->getUblVersion());
        $this->assertSame(0.5, (new SaleDetail())->getFactorIcbper());
        $this->assertSame('PEN', (new Summary())->getMoneda());
    }

    /**
     * Todas las fechas son DateTimeInterface: aceptan DateTime y DateTimeImmutable.
     *
     * @dataProvider modelProvider
     */
    public function testDatesAcceptImmutable(string $class): void
    {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        $model = $constructor && $constructor->getNumberOfRequiredParameters() > 0
            ? $reflection->newInstanceWithoutConstructor()
            : $reflection->newInstance();
        $date = new DateTimeImmutable('2026-11-29 10:30:00');

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $setter) {
            $type = $setter->getNumberOfParameters() === 1 ? $setter->getParameters()[0]->getType() : null;
            if (!$type instanceof ReflectionNamedType || !is_a($type->getName(), DateTimeInterface::class, true)) {
                continue;
            }
            $this->assertSame(DateTimeInterface::class, $type->getName(), $class.'::'.$setter->getName());
            $setter->invoke($model, $date);
            $getter = 'get'.substr($setter->getName(), 3);
            $this->assertSame($date, $model->{$getter}(), $class.'::'.$getter);
        }
        $this->addToAssertionCount(1);
    }

    public function testFloatAcceptsInt(): void
    {
        $detail = (new SaleDetail())->setMtoValorVenta(100);

        $this->assertSame(100.0, $detail->getMtoValorVenta());
    }

    public static function modelProvider(): array
    {
        $dir = __DIR__.'/../../src/Core/Model';
        $models = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $class = 'Greenter\\Model\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($dir) + 1));
            $reflection = new ReflectionClass($class);
            if ($reflection->isInstantiable() && $reflection->getProperties() !== []) {
                $models[$class] = [$class];
            }
        }
        ksort($models);

        return $models;
    }
}
