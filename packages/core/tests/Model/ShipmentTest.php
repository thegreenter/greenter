<?php

declare(strict_types=1);

namespace Tests\Greenter\Model;

use Greenter\Model\Despatch\Shipment;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ShipmentTest extends TestCase
{
    public function testContenedoresRechazaTexto()
    {
        $this->expectException(InvalidArgumentException::class);

        (new Shipment())->setContenedores(['0000001']);
    }
}
