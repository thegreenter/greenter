<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 16/07/2017
 * Time: 21:03.
 */

declare(strict_types=1);

namespace Greenter\Model\Company;

/**
 * Class Address.
 */
class Address
{
    /**
     * @var string|null
     */
    private ?string $ubigeo = null;

    /**
     * @var string|null
     */
    private ?string $pais = 'PE';

    /**
     * @var string|null
     */
    private ?string $departamento = null;

    /**
     * @var string|null
     */
    private ?string $provincia = null;

    /**
     * @var string|null
     */
    private ?string $distrito = null;

    /**
     * @var string|null
     */
    private ?string $urbanizacion = null;

    /**
     * @var string|null
     */
    private ?string $direccion = null;

    /**
     * Codigo Local Anexo.
     *
     * @var string|null
     */
    private ?string $codLocal = '0000';

    /**
     * @return string|null
     */
    public function getUbigeo(): ?string
    {
        return $this->ubigeo;
    }

    /**
     * @param string|null $ubigeo
     *
     * @return Address
     */
    public function setUbigeo(?string $ubigeo): Address
    {
        $this->ubigeo = $ubigeo;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPais(): ?string
    {
        return $this->pais;
    }

    /**
     * @param string|null $pais
     *
     * @return Address
     */
    public function setPais(?string $pais): Address
    {
        $this->pais = $pais;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDepartamento(): ?string
    {
        return $this->departamento;
    }

    /**
     * @param string|null $departamento
     *
     * @return Address
     */
    public function setDepartamento(?string $departamento): Address
    {
        $this->departamento = $departamento;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /**
     * @param string|null $provincia
     *
     * @return Address
     */
    public function setProvincia(?string $provincia): Address
    {
        $this->provincia = $provincia;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDistrito(): ?string
    {
        return $this->distrito;
    }

    /**
     * @param string|null $distrito
     *
     * @return Address
     */
    public function setDistrito(?string $distrito): Address
    {
        $this->distrito = $distrito;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getUrbanizacion(): ?string
    {
        return $this->urbanizacion;
    }

    /**
     * @param string|null $urbanizacion
     *
     * @return Address
     */
    public function setUrbanizacion(?string $urbanizacion): Address
    {
        $this->urbanizacion = $urbanizacion;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDireccion(): ?string
    {
        return $this->direccion;
    }

    /**
     * @param string|null $direccion
     *
     * @return Address
     */
    public function setDireccion(?string $direccion): Address
    {
        $this->direccion = $direccion;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getCodLocal(): ?string
    {
        return $this->codLocal;
    }

    /**
     * @param string|null $codLocal
     *
     * @return Address
     */
    public function setCodLocal(?string $codLocal): Address
    {
        $this->codLocal = $codLocal;

        return $this;
    }
}
