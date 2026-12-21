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
 * Class Company.
 */
class Company
{
    /**
     * @var string|null
     */
    private ?string $ruc = null;

    /**
     * @var string|null
     */
    private ?string $razonSocial = null;

    /**
     * @var string|null
     */
    private ?string $nombreComercial = null;

    /**
     * @var Address|null
     */
    private ?Address $domicilio = null;

    /**
     * @var string|null
     */
    private ?string $email = null;

    /**
     * @var string|null
     */
    private ?string $telefono = null;

    /**
     * @return string|null
     */
    public function getRuc(): ?string
    {
        return $this->ruc;
    }

    /**
     * @param string|null $ruc
     *
     * @return Company
     */
    public function setRuc(?string $ruc): Company
    {
        $this->ruc = $ruc;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getRazonSocial(): ?string
    {
        return $this->razonSocial;
    }

    /**
     * @param string|null $razonSocial
     *
     * @return Company
     */
    public function setRazonSocial(?string $razonSocial): Company
    {
        $this->razonSocial = $razonSocial;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getNombreComercial(): ?string
    {
        return $this->nombreComercial;
    }

    /**
     * @param string|null $nombreComercial
     *
     * @return Company
     */
    public function setNombreComercial(?string $nombreComercial): Company
    {
        $this->nombreComercial = $nombreComercial;

        return $this;
    }

    /**
     * @return Address|null
     */
    public function getDomicilio(): ?Address
    {
        return $this->domicilio;
    }

    /**
     * @param Address|null $domicilio
     *
     * @return Company
     */
    public function setDomicilio(?Address $domicilio): Company
    {
        $this->domicilio = $domicilio;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * @param string|null $email
     *
     * @return Company
     */
    public function setEmail(?string $email): Company
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    /**
     * @param string|null $telefono
     *
     * @return Company
     */
    public function setTelefono(?string $telefono): Company
    {
        $this->telefono = $telefono;

        return $this;
    }
}
