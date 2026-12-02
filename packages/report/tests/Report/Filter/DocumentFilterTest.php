<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 20/01/2018
 * Time: 17:13
 */

declare(strict_types=1);

namespace Tests\Greenter\Report\Filter;

use Greenter\Report\Filter\DocumentFilter;
use PHPUnit\Framework\TestCase;

class DocumentFilterTest extends TestCase
{

    /**
     * @var DocumentFilter
     */
    private $filter;

    protected function setUp(): void
    {
        $this->filter = new DocumentFilter();
    }

    /**
     * @dataProvider providerCodes
     * @param string $code
     * @param string $value
     */
    public function testGetValueCatalog($code, $value)
    {
        $value = $this->filter->getValueCatalog($value, $code);

        $this->assertNotEmpty($value);
    }

    /**
     * @dataProvider providerBadCodes
     * @param string $code
     * @param string $value
     */
    public function testGetValueCatalogWrong($code, $value)
    {
        $value = $this->filter->getValueCatalog($value, $code);

        $this->assertEmpty($value);
    }

    /**
     * Etiquetas de la representación impresa y, para el resto de códigos, la descripción de greenter/sunat-catalog.
     *
     * @dataProvider providerDescriptions
     */
    public function testDescription(string $code, string $value, string $expected)
    {
        $this->assertSame($expected, $this->filter->getValueCatalog($value, $code));
    }

    public function providerDescriptions()
    {
        return [
            'etiqueta factura' => ['01', '01', 'FACTURA'],
            'etiqueta retención' => ['01', '20', 'RETENCIÓN'],
            'tipo de documento de SUNAT' => ['01', '04', 'LIQUIDACIÓN DE COMPRA'],
            'etiqueta DNI' => ['06', '1', 'DNI'],
            'carné de extranjería' => ['06', '4', 'CARNET DE EXTRANJERÍA'],
            'pasaporte' => ['06', '7', 'PASAPORTE'],
            'moneda' => ['02', 'PEN', 'S/'],
            'nombre de moneda' => ['021', 'USD', 'DÓLARES AMERICANOS'],
            'modalidad de transporte' => ['18', '02', 'PRIVADO'],
            'estado del ítem' => ['19', '3', 'ANULADO'],
            'motivo de traslado' => ['20', '04', 'Traslado entre establecimientos de la misma empresa'],
            'motivo de traslado GRE' => ['20', '19', 'Traslado a zona primaria'],
            'detracción' => ['54', '019', 'Arrendamiento de bienes muebles'],
            'medio de pago' => ['59', '001', 'Depósito en cuenta'],
        ];
    }

    public function testValueAsInt()
    {
        $this->assertSame('DNI', $this->filter->getValueCatalog(1, '06'));
    }

    public function providerCodes()
    {
        return [
          ['01', '01'],
          ['01', '03'],
          ['021', 'PEN'],
          ['021', 'USD'],
        ];
    }

    public function providerBadCodes()
    {
        return [
            ['011', '01'],
            ['01', '50'],
            ['021', 'GB'],
            ['022', 'USD'],
            ['02', 'GBP'],
            ['06', 'X'],
            ['99', '01'],
        ];
    }
}