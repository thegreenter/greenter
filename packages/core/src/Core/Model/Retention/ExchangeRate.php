<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 11:00 AM.
 */

declare(strict_types=1);

namespace Greenter\Model\Retention;

use DateTimeInterface;

/**
 * Class ExchangeRate.
 */
class ExchangeRate
{
    /**
     * La moneda de referencia para el Tipo de Cambio.
     *
     * @var string
     */
    private ?string $monedaOrigen = null;

    /**
     * La moneda objetivo para la Tasa de Cambio.
     *
     * @var string
     */
    private ?string $monedaDestino = null;

    /**
     * Tipo de Cambio.
     *
     * @var float
     */
    private ?float $factor = null;

    /**
     * Fecha de cambio.
     *
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fecha = null;

    /**
     * @return string
     */
    public function getMonedaOrigen(): ?string
    {
        return $this->monedaOrigen;
    }

    /**
     * @param string $monedaOrigen
     *
     * @return ExchangeRate
     */
    public function setMonedaOrigen(?string $monedaOrigen): ExchangeRate
    {
        $this->monedaOrigen = $monedaOrigen;

        return $this;
    }

    /**
     * @return string
     */
    public function getMonedaDestino(): ?string
    {
        return $this->monedaDestino;
    }

    /**
     * @param string $monedaDestino
     *
     * @return ExchangeRate
     */
    public function setMonedaDestino(?string $monedaDestino): ExchangeRate
    {
        $this->monedaDestino = $monedaDestino;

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
     * @return ExchangeRate
     */
    public function setFactor(?float $factor): ExchangeRate
    {
        $this->factor = $factor;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFecha(): ?DateTimeInterface
    {
        return $this->fecha;
    }

    /**
     * @param DateTimeInterface $fecha
     *
     * @return ExchangeRate
     */
    public function setFecha(?DateTimeInterface $fecha): ExchangeRate
    {
        $this->fecha = $fecha;

        return $this;
    }
}
