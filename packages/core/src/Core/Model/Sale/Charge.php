<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 04/10/2018
 * Time: 23:03.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Charge.
 */
class Charge
{
    /**
     * @var string
     */
    private ?string $codigo = null;
    /**
     * @var float
     */
    private ?float $factor = null;
    /**
     * @var float
     */
    private ?float $monto = null;
    /**
     * @var float
     */
    private ?float $base = null;

    /**
     * @return string
     */
    public function getCodigo(): ?string
    {
        return $this->codigo;
    }

    /**
     * @param string $codigo
     *
     * @return Charge
     */
    public function setCodigo(?string $codigo): Charge
    {
        $this->codigo = $codigo;

        return $this;
    }

    /**
     * @return float
     */
    public function getFactor(): ?float
    {
        return $this->factor;
    }

    /**
     * @param float $factor
     *
     * @return Charge
     */
    public function setFactor(?float $factor): Charge
    {
        $this->factor = $factor;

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
     * @return Charge
     */
    public function setMonto(?float $monto): Charge
    {
        $this->monto = $monto;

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
     * @return Charge
     */
    public function setBase(?float $base): Charge
    {
        $this->base = $base;

        return $this;
    }
}
