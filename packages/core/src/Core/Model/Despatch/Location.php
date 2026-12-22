<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 07/08/2017
 * Time: 23:56.
 */

declare(strict_types=1);

namespace Greenter\Model\Despatch;

/**
 * Class Location.
 */
class Location
{
    /**
     * @var string
     */
    private ?string $ubigeo = null;

    /**
     * Direccion completa y detallada.
     *
     * @var string
     */
    private ?string $direccion = null;

    /**
     * Código de establecimiento de punto de llegada.
     *
     * @var string
     */
    private ?string $codLocal = null;
    /**
     * Número de RUC asociado al punto de llegada.
     *
     * @var string
     */
    private ?string $ruc = null;
    /**
     * Latitud del punto de georreferencia, en grados decimales (cbc:LatitudeDegreesMeasure),
     * hasta 3 enteros y 8 decimales.
     *
     * Ojo: la hoja de validaciones de SUNAT rotula este tag como «Longitud» y el de
     * longitud como «Latitud»; aquí se sigue la semántica de UBL.
     *
     * @var float|null
     */
    private ?float $latitud = null;
    /**
     * Longitud del punto de georreferencia, en grados decimales (cbc:LongitudeDegreesMeasure),
     * hasta 3 enteros y 8 decimales.
     *
     * @var float|null
     */
    private ?float $longitud = null;
    /**
     * Location constructor.
     *
     * @param string|null $ubigeo
     * @param string|null $direccion
     */
    public function __construct(?string $ubigeo, ?string $direccion)
    {
        $this->ubigeo = $ubigeo;
        $this->direccion = $direccion;
    }

    /**
     * @return string
     */
    public function getUbigeo(): ?string
    {
        return $this->ubigeo;
    }

    /**
     * @param string $ubigeo
     *
     * @return Location
     */
    public function setUbigeo(?string $ubigeo): Location
    {
        $this->ubigeo = $ubigeo;

        return $this;
    }

    /**
     * @return string
     */
    public function getDireccion(): ?string
    {
        return $this->direccion;
    }

    /**
     * @param string $direccion
     *
     * @return Location
     */
    public function setDireccion(?string $direccion): Location
    {
        $this->direccion = $direccion;

        return $this;
    }

    /**
     * @return string
     */
    public function getCodLocal(): ?string
    {
        return $this->codLocal;
    }

    /**
     * @param string|null $codLocal
     * @return Location
     */
    public function setCodLocal(?string $codLocal): Location
    {
        $this->codLocal = $codLocal;
        return $this;
    }

    /**
     * @return string
     */
    public function getRuc(): ?string
    {
        return $this->ruc;
    }

    /**
     * @param string|null $ruc
     * @return Location
     */
    public function setRuc(?string $ruc): Location
    {
        $this->ruc = $ruc;
        return $this;
    }

    /**
     * @return float|null
     */
    public function getLatitud(): ?float
    {
        return $this->latitud;
    }

    /**
     * @param float|null $latitud
     * @return Location
     */
    public function setLatitud(?float $latitud): Location
    {
        $this->latitud = $latitud;
        return $this;
    }

    /**
     * @return float|null
     */
    public function getLongitud(): ?float
    {
        return $this->longitud;
    }

    /**
     * @param float|null $longitud
     * @return Location
     */
    public function setLongitud(?float $longitud): Location
    {
        $this->longitud = $longitud;
        return $this;
    }
}
