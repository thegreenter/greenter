<?php

declare(strict_types=1);

namespace Greenter\Model\Despatch;

class Vehicle
{
    /**
     * @var string
     */
    private ?string $placa = null;
    /**
     * @var string
     */
    private ?string $tarjetaCirculacion = null;
    /**
     * Autorización especial del vehículo (entidad emisora y número).
     *
     * @var Autorizacion|null
     */
    private ?Autorizacion $autorizacion = null;
    /**
     * @var Vehicle[]
     */
    private ?array $secundarios = null;

    /**
     * @return string
     */
    public function getPlaca(): ?string
    {
        return $this->placa;
    }

    /**
     * @param string|null $placa
     * @return Vehicle
     */
    public function setPlaca(?string $placa): Vehicle
    {
        $this->placa = $placa;
        return $this;
    }

    /**
     * @return string
     */
    public function getTarjetaCirculacion(): ?string
    {
        return $this->tarjetaCirculacion;
    }

    /**
     * @param string|null $tarjetaCirculacion
     * @return Vehicle
     */
    public function setTarjetaCirculacion(?string $tarjetaCirculacion): Vehicle
    {
        $this->tarjetaCirculacion = $tarjetaCirculacion;
        return $this;
    }

    /**
     * @return Autorizacion|null
     */
    public function getAutorizacion(): ?Autorizacion
    {
        return $this->autorizacion;
    }

    /**
     * @param Autorizacion|null $autorizacion
     * @return Vehicle
     */
    public function setAutorizacion(?Autorizacion $autorizacion): Vehicle
    {
        $this->autorizacion = $autorizacion;
        return $this;
    }

    /**
     * @return Vehicle[]
     */
    public function getSecundarios(): ?array
    {
        return $this->secundarios;
    }

    /**
     * @param Vehicle[] $secundarios
     * @return Vehicle
     */
    public function setSecundarios(?array $secundarios): Vehicle
    {
        $this->secundarios = $secundarios;
        return $this;
    }
}