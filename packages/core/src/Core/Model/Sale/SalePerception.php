<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 30/07/2017
 * Time: 15:10.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class SalePerception.
 */
class SalePerception
{
    /**
     * @var string
     */
    private ?string $regimen = null;

    /**
     * @var float
     */
    private ?float $tasa = null;

    /**
     * @var float
     */
    private ?float $base = null;

    /**
     * @var float
     */
    private ?float $monto = null;

    /**
     * @var float
     */
    private ?float $total = null;

    /**
     * @return string
     */
    public function getRegimen(): ?string
    {
        return $this->regimen;
    }

    /**
     * @param string $regimen
     *
     * @return SalePerception
     */
    public function setRegimen(?string $regimen): SalePerception
    {
        $this->regimen = $regimen;

        return $this;
    }

    /**
     * @return float
     */
    public function getTasa(): ?float
    {
        return $this->tasa;
    }

    /**
     * @param float $tasa
     *
     * @return SalePerception
     */
    public function setTasa(?float $tasa): SalePerception
    {
        $this->tasa = $tasa;

        return $this;
    }

    /**
     * @return float
     */
    public function getBase(): ?float
    {
        return $this->base;
    }

    /**
     * @param float $base
     *
     * @return SalePerception
     */
    public function setBase(?float $base): SalePerception
    {
        $this->base = $base;

        return $this;
    }

    /**
     * @return float
     */
    public function getMonto(): ?float
    {
        return $this->monto;
    }

    /**
     * @param float $monto
     *
     * @return SalePerception
     */
    public function setMonto(?float $monto): SalePerception
    {
        $this->monto = $monto;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotal(): ?float
    {
        return $this->total;
    }

    /**
     * @param float $total
     *
     * @return SalePerception
     */
    public function setTotal(?float $total): SalePerception
    {
        $this->total = $total;

        return $this;
    }
}
