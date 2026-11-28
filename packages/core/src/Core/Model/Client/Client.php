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
    private ?string $rznSocial = null;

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
    private ?Address $address = null;

    /**
     * @var string|null
     */
    private ?string $email = null;

    /**
     * @var string|null
     */
    private ?string $telephone = null;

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
    public function getRznSocial(): ?string
    {
        return $this->rznSocial;
    }

    /**
     * @param string|null $rznSocial
     *
     * @return Client
     */
    public function setRznSocial(?string $rznSocial): Client
    {
        $this->rznSocial = $rznSocial;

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
    public function getAddress(): ?Address
    {
        return $this->address;
    }

    /**
     * @param Address|null $address
     *
     * @return Client
     */
    public function setAddress(?Address $address): Client
    {
        $this->address = $address;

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
    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    /**
     * @param string|null $telephone
     *
     * @return Client
     */
    public function setTelephone(?string $telephone): Client
    {
        $this->telephone = $telephone;

        return $this;
    }
}
