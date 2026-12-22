<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 21/01/2018
 * Time: 20:05
 */

declare(strict_types=1);

namespace Tests\Greenter\Report\Filter;

use Greenter\Model\Sale\Legend;
use Greenter\Report\Filter\ResolveFilter;
use PHPUnit\Framework\TestCase;

class ResolverFilterTest extends TestCase
{
    /**
     * @var ResolveFilter
     */
    private $filter;

    /**
     * @var Legend[]
     */
    private $legends;

    protected function setUp(): void
    {
        $this->filter = new ResolveFilter();
        $this->legends = [
            (new Legend())->setCodigo('1000')->setValor('SON CIENT CON 00/100')
        ];
    }

    public function testGetLegend()
    {
        $result = $this->filter->getValueLegend($this->legends, '1000');

        $this->assertNotEmpty($result);
    }

    public function testGetLegendNotFound()
    {
        $result = $this->filter->getValueLegend($this->legends, '1002');

        $this->assertEmpty($result);
    }
}