<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 07/08/2017
 * Time: 23:01.
 */

declare(strict_types=1);

namespace Greenter\Model\Client;

use Greenter\Model\Company\Address;

/**
 * Class Client.
 */
class Client
{
    /**
     * @var string|null
     */
    private ?string $tipoDoc = null;

    /**
     * @var string|null
     */
    private ?string $numDoc = null;

    /**
     * @var string|null
     */
    private ?string $razonSocial = null;

    /**
     * Nombre comercial (cac:PartyName/cbc:Name).
     *
     * Usado en el cliente de percepciones y el proveedor de retenciones.
     *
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
    public function getTipoDoc(): ?string
    {
        return $this->tipoDoc;
    }

    /**
     * @param string|null $tipoDoc
     *
     * @return Client
     */
    public function setTipoDoc(?string $tipoDoc): Client
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getNumDoc(): ?string
    {
        return $this->numDoc;
    }

    /**
     * @param string|null $numDoc
     *
     * @return Client
     */
    public function setNumDoc(?string $numDoc): Client
    {
        $this->numDoc = $numDoc;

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
     * @return Client
     */
    public function setRazonSocial(?string $razonSocial): Client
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
     * @return Client
     */
    public function setNombreComercial(?string $nombreComercial): Client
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
     * @return Client
     */
    public function setDomicilio(?Address $domicilio): Client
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
     * @return Client
     */
    public function setEmail(?string $email): Client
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
     * @return Client
     */
    public function setTelefono(?string $telefono): Client
    {
        $this->telefono = $telefono;

        return $this;
    }
}
