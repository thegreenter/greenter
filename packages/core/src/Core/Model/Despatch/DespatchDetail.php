<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 07/08/2017
 * Time: 21:42.
 */

declare(strict_types=1);

namespace Greenter\Model\Despatch;

use Greenter\Model\Sale\DetailAttribute;

/**
 * Class DespatchDetail.
 */
class DespatchDetail
{
    /**
     * @var string
     */
    private ?string $codigo = null;
    /**
     * @var string
     */
    private ?string $descripcion = null;
    /**
     * @var string
     */
    private ?string $unidad = null;
    /**
     * @var float
     */
    private ?float $cantidad = null;
    /**
     * Codigo de Producto - SUNAT.
     *
     * @var string
     */
    private ?string $codSunat = null;

    /**
     * Código GTIN del bien (cac:StandardItemIdentification/cbc:ID): de 8, 12, 13 o 14 caracteres.
     *
     * @var string|null
     */
    private ?string $gtin = null;

    /**
     * @var DetailAttribute[]
     */
    private ?array $atributos = null;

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
     * @return DespatchDetail
     */
    public function setCodigo(?string $codigo): DespatchDetail
    {
        $this->codigo = $codigo;

        return $this;
    }

    /**
     * @return string
     */
    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    /**
     * @param string $descripcion
     *
     * @return DespatchDetail
     */
    public function setDescripcion(?string $descripcion): DespatchDetail
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    /**
     * @return string
     */
    public function getUnidad(): ?string
    {
        return $this->unidad;
    }

    /**
     * @param string $unidad
     *
     * @return DespatchDetail
     */
    public function setUnidad(?string $unidad): DespatchDetail
    {
        $this->unidad = $unidad;

        return $this;
    }

    /**
     * @return float
     */
    public function getCantidad(): ?float
    {
        return $this->cantidad;
    }

    /**
     * @param float $cantidad
     *
     * @return DespatchDetail
     */
    public function setCantidad(?float $cantidad): DespatchDetail
    {
        $this->cantidad = $cantidad;

        return $this;
    }

    /**
     * @return string
     */
    public function getCodSunat(): ?string
    {
        return $this->codSunat;
    }

    /**
     * @param string $codSunat
     *
     * @return DespatchDetail
     */
    public function setCodSunat(?string $codSunat): DespatchDetail
    {
        $this->codSunat = $codSunat;

        return $this;
    }

    /**
     * @return DetailAttribute[]
     */
    public function getAtributos(): ?array
    {
        return $this->atributos;
    }

    /**
     * @param DetailAttribute[] $atributos
     * @return DespatchDetail
     */
    public function setAtributos(?array $atributos): DespatchDetail
    {
        $this->atributos = $atributos;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getGtin(): ?string
    {
        return $this->gtin;
    }

    /**
     * @param string|null $gtin
     *
     * @return DespatchDetail
     */
    public function setGtin(?string $gtin): DespatchDetail
    {
        $this->gtin = $gtin;

        return $this;
    }
}
