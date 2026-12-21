<?php
/**
 * Created by PhpStorm.
 * User: Soporte
 * Date: 9/10/2018
 * Time: 12:09.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

use DateTimeInterface;

/**
 * Class DetailAttribute.
 */
class DetailAttribute
{
    /**
     * @var string
     */
    private ?string $codigo = null;
    /**
     * @var string
     */
    private ?string $nombre = null;
    /**
     * @var string
     */
    private ?string $valor = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fechaInicio = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $horaInicio = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fechaFin = null;
    /**
     * @var int
     */
    private ?int $duracion = null;
    /**
     * @var float
     */
    private ?float $cantidad = null;
    /**
     * @var string
     */
    private ?string $unidad = null;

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
     * @return DetailAttribute
     */
    public function setCodigo(?string $codigo): DetailAttribute
    {
        $this->codigo = $codigo;

        return $this;
    }

    /**
     * @return string
     */
    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    /**
     * @param string $nombre
     *
     * @return DetailAttribute
     */
    public function setNombre(?string $nombre): DetailAttribute
    {
        $this->nombre = $nombre;

        return $this;
    }

    /**
     * @return string
     */
    public function getValor(): ?string
    {
        return $this->valor;
    }

    /**
     * @param string $valor
     *
     * @return DetailAttribute
     */
    public function setValor(?string $valor): DetailAttribute
    {
        $this->valor = $valor;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaInicio(): ?DateTimeInterface
    {
        return $this->fechaInicio;
    }

    /**
     * @param DateTimeInterface|null $fechaInicio
     *
     * @return DetailAttribute
     */
    public function setFechaInicio(?DateTimeInterface $fechaInicio): DetailAttribute
    {
        $this->fechaInicio = $fechaInicio;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaFin(): ?DateTimeInterface
    {
        return $this->fechaFin;
    }

    /**
     * @param DateTimeInterface|null $fechaFin
     *
     * @return DetailAttribute
     */
    public function setFechaFin(?DateTimeInterface $fechaFin): DetailAttribute
    {
        $this->fechaFin = $fechaFin;

        return $this;
    }

    /**
     * @return int
     */
    public function getDuracion(): ?int
    {
        return $this->duracion;
    }

    /**
     * @param int $duracion
     *
     * @return DetailAttribute
     */
    public function setDuracion(?int $duracion): DetailAttribute
    {
        $this->duracion = $duracion;

        return $this;
    }

    /**
     * Hora de inicio (cbc:StartTime), p. ej. conceptos 3060 y 4047.
     *
     * @return DateTimeInterface|null
     */
    public function getHoraInicio(): ?DateTimeInterface
    {
        return $this->horaInicio;
    }

    /**
     * @param DateTimeInterface|null $horaInicio
     *
     * @return DetailAttribute
     */
    public function setHoraInicio(?DateTimeInterface $horaInicio): DetailAttribute
    {
        $this->horaInicio = $horaInicio;

        return $this;
    }

    /**
     * Valor numérico del concepto (cbc:ValueQuantity), p. ej. conceptos 3006 y 7019.
     *
     * @return float
     */
    public function getCantidad(): ?float
    {
        return $this->cantidad;
    }

    /**
     * @param float $cantidad
     *
     * @return DetailAttribute
     */
    public function setCantidad(?float $cantidad): DetailAttribute
    {
        $this->cantidad = $cantidad;

        return $this;
    }

    /**
     * Unidad de medida de la cantidad (cbc:ValueQuantity@unitCode), p. ej. TNE.
     *
     * @return string
     */
    public function getUnidad(): ?string
    {
        return $this->unidad;
    }

    /**
     * @param string $unidad
     *
     * @return DetailAttribute
     */
    public function setUnidad(?string $unidad): DetailAttribute
    {
        $this->unidad = $unidad;

        return $this;
    }
}
