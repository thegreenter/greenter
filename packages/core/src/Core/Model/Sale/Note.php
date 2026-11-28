<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 21:51.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Note.
 */
class Note extends BaseSale
{
    /**
     * @var string
     */
    private ?string $codMotivo = null;

    /**
     * @var string
     */
    private ?string $desMotivo = null;

    /**
     * @var string
     */
    private ?string $tipDocAfectado = null;

    /**
     * @var string
     */
    private ?string $numDocfectado = null;

    /**
     * @var SalePerception
     */
    private ?SalePerception $perception = null;

    /**
     * @var float
     */
    private ?float $valorVenta = null;

    /**
     * @var float
     */
    private ?float $subTotal = null;

    /**
     * Detracción, solo para nota de débito (08).
     *
     * @var Detraction|null
     */
    private ?Detraction $detraccion = null;

    /**
     * @return string
     */
    public function getCodMotivo(): ?string
    {
        return $this->codMotivo;
    }

    /**
     * @param string $codMotivo
     *
     * @return Note
     */
    public function setCodMotivo(?string $codMotivo): Note
    {
        $this->codMotivo = $codMotivo;

        return $this;
    }

    /**
     * @return string
     */
    public function getDesMotivo(): ?string
    {
        return $this->desMotivo;
    }

    /**
     * @param string $desMotivo
     *
     * @return Note
     */
    public function setDesMotivo(?string $desMotivo): Note
    {
        $this->desMotivo = $desMotivo;

        return $this;
    }

    /**
     * @return string
     */
    public function getTipDocAfectado(): ?string
    {
        return $this->tipDocAfectado;
    }

    /**
     * @param string $tipDocAfectado
     *
     * @return Note
     */
    public function setTipDocAfectado(?string $tipDocAfectado): Note
    {
        $this->tipDocAfectado = $tipDocAfectado;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumDocfectado(): ?string
    {
        return $this->numDocfectado;
    }

    /**
     * @param string $numDocfectado
     *
     * @return Note
     */
    public function setNumDocfectado(?string $numDocfectado): Note
    {
        $this->numDocfectado = $numDocfectado;

        return $this;
    }

    /**
     * @return SalePerception
     */
    public function getPerception(): ?SalePerception
    {
        return $this->perception;
    }

    /**
     * @param SalePerception $perception
     *
     * @return Note
     */
    public function setPerception(?SalePerception $perception): Note
    {
        $this->perception = $perception;

        return $this;
    }

    /**
     * @return float
     */
    public function getValorVenta(): ?float
    {
        return $this->valorVenta;
    }

    /**
     * @param float $valorVenta
     *
     * @return Note
     */
    public function setValorVenta(?float $valorVenta): Note
    {
        $this->valorVenta = $valorVenta;

        return $this;
    }

    /**
     * @return float
     */
    public function getSubTotal(): ?float
    {
        return $this->subTotal;
    }

    /**
     * @param float $subTotal
     *
     * @return Note
     */
    public function setSubTotal(?float $subTotal): Note
    {
        $this->subTotal = $subTotal;

        return $this;
    }

    /**
     * @return Detraction|null
     */
    public function getDetraccion(): ?Detraction
    {
        return $this->detraccion;
    }

    /**
     * Detracción, solo para nota de débito (08).
     *
     * @param Detraction|null $detraccion
     *
     * @return Note
     */
    public function setDetraccion(?Detraction $detraccion): Note
    {
        $this->detraccion = $detraccion;

        return $this;
    }
}
