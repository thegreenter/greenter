<?php

declare(strict_types=1);

namespace Greenter\Model\Despatch;

/**
 * Class AdditionalDoc.
 */
class AdditionalDoc
{
    /**
     * Tipo de documento (Descripción)
     *
     * @var string
     */
    private ?string $tipoDesc = null;

    /**
     * @var string
     */
    private ?string $tipo = null;

    /**
     * @var string
     */
    private ?string $numero = null;

    /**
     * RUC Emisor
     *
     * @var string
     */
    private ?string $rucEmisor = null;

    /**
     * @return string
     */
    public function getTipoDesc(): ?string
    {
        return $this->tipoDesc;
    }

    /**
     * @param string|null $tipoDesc
     * @return AdditionalDoc
     */
    public function setTipoDesc(?string $tipoDesc): AdditionalDoc
    {
        $this->tipoDesc = $tipoDesc;
        return $this;
    }

    /**
     * @return string
     */
    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    /**
     * @param string|null $tipo
     * @return AdditionalDoc
     */
    public function setTipo(?string $tipo): AdditionalDoc
    {
        $this->tipo = $tipo;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getNumero(): ?string
    {
        return $this->numero;
    }

    /**
     * @param string|null $numero
     * @return AdditionalDoc
     */
    public function setNumero(?string $numero): AdditionalDoc
    {
        $this->numero = $numero;
        return $this;
    }

    /**
     * @return string
     */
    public function getRucEmisor(): ?string
    {
        return $this->rucEmisor;
    }

    /**
     * @param string|null $rucEmisor
     * @return AdditionalDoc
     */
    public function setRucEmisor(?string $rucEmisor): AdditionalDoc
    {
        $this->rucEmisor = $rucEmisor;
        return $this;
    }
}