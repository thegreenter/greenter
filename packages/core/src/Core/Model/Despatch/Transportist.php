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
    private ?string $rznSocial = null;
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
    private ?string $nroMtc = null;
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
    public function getRznSocial(): ?string
    {
        return $this->rznSocial;
    }

    /**
     * @param string $rznSocial
     *
     * @return Transportist
     */
    public function setRznSocial(?string $rznSocial): Transportist
    {
        $this->rznSocial = $rznSocial;

        return $this;
    }

    /**
     * @return string
     */
    public function getNroMtc(): ?string
    {
        return $this->nroMtc;
    }

    /**
     * @param string|null $nroMtc
     * @return Transportist
     */
    public function setNroMtc(?string $nroMtc): Transportist
    {
        $this->nroMtc = $nroMtc;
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
