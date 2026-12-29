<?php

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Detraction.
 */
class Detraction
{
    /**
     * Porcentaje de la detracción.
     *
     * @var float
     */
    private ?float $porcentaje = null;

    /**
     * Monto de la detracción, siempre en soles.
     *
     * @var float
     */
    private ?float $monto = null;

    /**
     * @var string
     */
    private ?string $cuenta = null;

    /**
     * @var string
     */
    private ?string $medioPago = null;

    /**
     * @var string
     */
    private ?string $codBien = null;

    /**
     * @return float
     */
    public function getPorcentaje(): ?float
    {
        return $this->porcentaje;
    }

    /**
     * @param float $porcentaje
     *
     * @return Detraction
     */
    public function setPorcentaje(?float $porcentaje): Detraction
    {
        $this->porcentaje = $porcentaje;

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
     * @return Detraction
     */
    public function setMonto(?float $monto): Detraction
    {
        $this->monto = $monto;

        return $this;
    }

    /**
     * @return string
     */
    public function getCuenta(): ?string
    {
        return $this->cuenta;
    }

    /**
     * @param string $cuenta
     *
     * @return Detraction
     */
    public function setCuenta(?string $cuenta): Detraction
    {
        $this->cuenta = $cuenta;

        return $this;
    }

    /**
     * @return string
     */
    public function getMedioPago(): ?string
    {
        return $this->medioPago;
    }

    /**
     * @param string $medioPago
     *
     * @return Detraction
     */
    public function setMedioPago(?string $medioPago): Detraction
    {
        $this->medioPago = $medioPago;

        return $this;
    }

    /**
     * @return string
     */
    public function getCodBien(): ?string
    {
        return $this->codBien;
    }

    /**
     * @param string $codBien
     *
     * @return Detraction
     */
    public function setCodBien(?string $codBien): Detraction
    {
        $this->codBien = $codBien;

        return $this;
    }
}
