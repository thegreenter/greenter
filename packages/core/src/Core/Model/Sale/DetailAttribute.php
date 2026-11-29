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
    private ?string $code = null;
    /**
     * @var string
     */
    private ?string $name = null;
    /**
     * @var string
     */
    private ?string $value = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fecInicio = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $horaInicio = null;
    /**
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fecFin = null;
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
    public function getCode(): ?string
    {
        return $this->code;
    }

    /**
     * @param string $code
     *
     * @return DetailAttribute
     */
    public function setCode(?string $code): DetailAttribute
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @return string
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string $name
     *
     * @return DetailAttribute
     */
    public function setName(?string $name): DetailAttribute
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return string
     */
    public function getValue(): ?string
    {
        return $this->value;
    }

    /**
     * @param string $value
     *
     * @return DetailAttribute
     */
    public function setValue(?string $value): DetailAttribute
    {
        $this->value = $value;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFecInicio(): ?DateTimeInterface
    {
        return $this->fecInicio;
    }

    /**
     * @param DateTimeInterface|null $fecInicio
     *
     * @return DetailAttribute
     */
    public function setFecInicio(?DateTimeInterface $fecInicio): DetailAttribute
    {
        $this->fecInicio = $fecInicio;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFecFin(): ?DateTimeInterface
    {
        return $this->fecFin;
    }

    /**
     * @param DateTimeInterface|null $fecFin
     *
     * @return DetailAttribute
     */
    public function setFecFin(?DateTimeInterface $fecFin): DetailAttribute
    {
        $this->fecFin = $fecFin;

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
