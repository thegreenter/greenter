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
    private ?string $motivo = null;

    /**
     * Documento que se modifica (cac:BillingReference).
     *
     * @var Document|null
     */
    private ?Document $docAfectado = null;

    /**
     * @var SalePerception
     */
    private ?SalePerception $percepcion = null;

    /**
     * @var float
     */
    private ?float $valorVenta = null;

    /**
     * @var float
     */
    private ?float $precioVenta = null;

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
    public function getMotivo(): ?string
    {
        return $this->motivo;
    }

    /**
     * @param string $motivo
     *
     * @return Note
     */
    public function setMotivo(?string $motivo): Note
    {
        $this->motivo = $motivo;

        return $this;
    }

    /**
     * @return Document|null
     */
    public function getDocAfectado(): ?Document
    {
        return $this->docAfectado;
    }

    /**
     * @param Document|null $docAfectado
     *
     * @return Note
     */
    public function setDocAfectado(?Document $docAfectado): Note
    {
        $this->docAfectado = $docAfectado;

        return $this;
    }

    /**
     * @return SalePerception
     */
    public function getPercepcion(): ?SalePerception
    {
        return $this->percepcion;
    }

    /**
     * @param SalePerception $percepcion
     *
     * @return Note
     */
    public function setPercepcion(?SalePerception $percepcion): Note
    {
        $this->percepcion = $percepcion;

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
    public function getPrecioVenta(): ?float
    {
        return $this->precioVenta;
    }

    /**
     * @param float $precioVenta
     *
     * @return Note
     */
    public function setPrecioVenta(?float $precioVenta): Note
    {
        $this->precioVenta = $precioVenta;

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
