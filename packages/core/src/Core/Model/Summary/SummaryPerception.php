<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 19/11/2017
 * Time: 19:37.
 */

declare(strict_types=1);

namespace Greenter\Model\Summary;

/**
 * Class SummaryPerception
 * Perception for Summary.
 */
class SummaryPerception
{
    /**
     * Tasa de la percepción.
     *
     * @var string
     */
    private ?string $regimen = null;

    /**
     * Tasa de la percepción.
     *
     * @var float
     */
    private ?float $tasa = null;

    /**
     * Base imponible percepción.
     *
     * @var float
     */
    private ?float $base = null;

    /**
     * Monto de la percepción.
     *
     * @var float
     */
    private ?float $monto = null;

    /**
     * Monto total a cobrar incluida la percepción.
     *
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
     * @return SummaryPerception
     */
    public function setRegimen(?string $regimen): SummaryPerception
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
     * @return SummaryPerception
     */
    public function setTasa(?float $tasa): SummaryPerception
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
     * @return SummaryPerception
     */
    public function setBase(?float $base): SummaryPerception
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
     * @return SummaryPerception
     */
    public function setMonto(?float $monto): SummaryPerception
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
     * @return SummaryPerception
     */
    public function setTotal(?float $total): SummaryPerception
    {
        $this->total = $total;

        return $this;
    }
}
