<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 23:26
 */

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use Tests\Fixtures\GeneratorFactory;
use Tests\Fixtures\SharedStore;

trait SharedBuilderTrait
{
    private function getShared()
    {
        return new SharedStore();
    }

    private function createDocument(string $type)
    {
        $factory = new GeneratorFactory();
        $factory->shared = $this->getShared();
        $generator = $factory->create($type);

        return $generator->create();
    }
}