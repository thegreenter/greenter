<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 07/08/2017
 * Time: 23:39.
 */

declare(strict_types=1);

namespace Greenter\Model\Despatch;

/**
 * Class Transportist.
 */
class Transportist
{
    /**
     * @var string
     */
    private ?string $tipoDoc = null;
    /**
     * @var string
     */
    private ?string $numDoc = null;
    /**
     * @var string
     */
    private ?string $razonSocial = null;
    /**
     * Autorización especial del transportista (campo 45).
     *
     * @var Autorizacion|null
     */
    private ?Autorizacion $autorizacion = null;
    /**
     * Número de Registro MTC.
     *
     * @var string
     */
    private ?string $registroMtc = null;
    /**
     * @return string
     */
    public function getTipoDoc(): ?string
    {
        return $this->tipoDoc;
    }

    /**
     * @param string $tipoDoc
     *
     * @return Transportist
     */
    public function setTipoDoc(?string $tipoDoc): Transportist
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumDoc(): ?string
    {
        return $this->numDoc;
    }

    /**
     * @param string $numDoc
     *
     * @return Transportist
     */
    public function setNumDoc(?string $numDoc): Transportist
    {
        $this->numDoc = $numDoc;

        return $this;
    }

    /**
     * @return string
     */
    public function getRazonSocial(): ?string
    {
        return $this->razonSocial;
    }

    /**
     * @param string $razonSocial
     *
     * @return Transportist
     */
    public function setRazonSocial(?string $razonSocial): Transportist
    {
        $this->razonSocial = $razonSocial;

        return $this;
    }

    /**
     * @return string
     */
    public function getRegistroMtc(): ?string
    {
        return $this->registroMtc;
    }

    /**
     * @param string|null $registroMtc
     * @return Transportist
     */
    public function setRegistroMtc(?string $registroMtc): Transportist
    {
        $this->registroMtc = $registroMtc;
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
     *
     * @return Transportist
     */
    public function setAutorizacion(?Autorizacion $autorizacion): Transportist
    {
        $this->autorizacion = $autorizacion;

        return $this;
    }
}
