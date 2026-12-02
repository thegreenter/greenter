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
use Greenter\SunatCatalog\Catalogs;
use Greenter\SunatCatalog\Source;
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
            'motivo de traslado GRE' => ['20', '19', 'Traslado de mercancía extranjera'],
            'unidad de medida GRE' => ['65', 'UNI', 'UNIDADES (UNI)'],
            'documento relacionado GRE' => ['61', '91', 'Manifiesto de carga (MC)'],
            'detracción' => ['54', '019', 'Arrendamiento de bienes muebles'],
            'medio de pago' => ['59', '001', 'Depósito en cuenta'],
        ];
    }

    /**
     * Con catálogos propios solo se busca en ellos (sin la fuente GRE, el motivo 19 no existe).
     */
    public function testCustomCatalogs()
    {
        $filter = new DocumentFilter(new Catalogs(Source::Cpe));

        $this->assertSame('', $filter->getValueCatalog('19', '20'));
        $this->assertSame('Venta', $filter->getValueCatalog('01', '20'));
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

    /**
     * Códigos e ids de catálogo inválidos por formato, para no depender de los datos de greenter/sunat-catalog:
     * los códigos de los catálogos 01 y 06 tienen 2 y 1 caracteres, los ids de catálogo son de 2 dígitos ("06"),
     * subcatálogos ("25.1") o letra-guion-número ("D-37"), y 021 es la etiqueta local del nombre de moneda.
     */
    public function providerBadCodes()
    {
        return [
            'id de 3 dígitos' => ['011', '01'],
            'id con letras' => ['ZZ', '01'],
            'código de 3 letras en 01' => ['01', 'ZZZ'],
            'código de 2 caracteres en 06' => ['06', 'ZZ'],
            'moneda sin nombre local' => ['021', 'GB'],
            'moneda sin símbolo local' => ['02', 'GBP'],
            'id 022' => ['022', 'USD'],
            'vacío' => ['', ''],
        ];
    }

    /**
     * Las instancias sin catálogos propios comparten los de Source::Cpe y Source::Gre.
     */
    public function testDefaultCatalogsAreShared()
    {
        $catalogs = new \ReflectionProperty(DocumentFilter::class, 'catalogs');
        $catalogs->setAccessible(true);

        $first = $catalogs->getValue(new DocumentFilter());
        $this->assertSame($first, $catalogs->getValue(new DocumentFilter()));
        $this->assertCount(2, $first);
        $this->assertNotSame($first, $catalogs->getValue(new DocumentFilter(new Catalogs(Source::Cpe))));
    }
}