<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 07/08/2017
 * Time: 21:42.
 */

declare(strict_types=1);

namespace Greenter\Model\Despatch;

use DateTimeInterface;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;

/**
 * Class Despatch.
 */
class Despatch implements DocumentInterface
{
    /**
     * @var string
     */
    private ?string $tipoDoc = null;
    /**
     * Serie del Documento (ejem: T001).
     *
     * @var string
     */
    private ?string $serie = null;
    /**
     * @var string
     */
    private ?string $correlativo = null;
    /**
     * @var string
     */
    private ?string $observacion = null;
    /**
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fechaEmision = null;
    /**
     * @var Company
     */
    private ?Company $emisor = null;
    /**
     * @var Client
     */
    private ?Client $destinatario = null;
    /**
     * Datos del Proveedor. (cuando se ingrese).
     *
     * @var Client
     */
    private ?Client $proveedor = null;
    /**
     * Datos del Comprador.
     *
     * @var Client
     */
    private ?Client $comprador = null;
    /**
     * @var Shipment
     */
    private ?Shipment $envio = null;
    /**
     * @var AdditionalDoc[]
     */
    private ?array $docsRelacionados = null;
    /**
     * @var DespatchDetail[]
     */
    private ?array $items = null;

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
     * @return Despatch
     */
    public function setTipoDoc(?string $tipoDoc): Despatch
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

    /**
     * @return string
     */
    public function getSerie(): ?string
    {
        return $this->serie;
    }

    /**
     * @param string $serie
     *
     * @return Despatch
     */
    public function setSerie(?string $serie): Despatch
    {
        $this->serie = $serie;

        return $this;
    }

    /**
     * @return string
     */
    public function getCorrelativo(): ?string
    {
        return $this->correlativo;
    }

    /**
     * @param string $correlativo
     *
     * @return Despatch
     */
    public function setCorrelativo(?string $correlativo): Despatch
    {
        $this->correlativo = $correlativo;

        return $this;
    }

    /**
     * @return string
     */
    public function getObservacion(): ?string
    {
        return $this->observacion;
    }

    /**
     * @param string $observacion
     *
     * @return Despatch
     */
    public function setObservacion(?string $observacion): Despatch
    {
        $this->observacion = $observacion;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFechaEmision(): ?DateTimeInterface
    {
        return $this->fechaEmision;
    }

    /**
     * @param DateTimeInterface $fechaEmision
     *
     * @return Despatch
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): Despatch
    {
        $this->fechaEmision = $fechaEmision;

        return $this;
    }

    /**
     * @return Company
     */
    public function getEmisor(): ?Company
    {
        return $this->emisor;
    }

    /**
     * @param Company $emisor
     *
     * @return Despatch
     */
    public function setEmisor(?Company $emisor): Despatch
    {
        $this->emisor = $emisor;

        return $this;
    }

    /**
     * @return Client
     */
    public function getDestinatario(): ?Client
    {
        return $this->destinatario;
    }

    /**
     * @param Client $destinatario
     *
     * @return Despatch
     */
    public function setDestinatario(?Client $destinatario): Despatch
    {
        $this->destinatario = $destinatario;

        return $this;
    }

    /**
     * @return Client
     */
    public function getProveedor(): ?Client
    {
        return $this->proveedor;
    }

    /**
     * @param Client|null $proveedor
     *
     * @return Despatch
     */
    public function setProveedor(?Client $proveedor): Despatch
    {
        $this->proveedor = $proveedor;

        return $this;
    }

    /**
     * @return Client
     */
    public function getComprador(): ?Client
    {
        return $this->comprador;
    }

    /**
     * @param Client|null $comprador
     *
     * @return Despatch
     */
    public function setComprador(?Client $comprador): Despatch
    {
        $this->comprador = $comprador;

        return $this;
    }

    /**
     * @return Shipment
     */
    public function getEnvio(): ?Shipment
    {
        return $this->envio;
    }

    /**
     * @param Shipment $envio
     *
     * @return Despatch
     */
    public function setEnvio(?Shipment $envio): Despatch
    {
        $this->envio = $envio;

        return $this;
    }

    /**
     * @return AdditionalDoc[]
     */
    public function getDocsRelacionados(): ?array
    {
        return $this->docsRelacionados;
    }

    /**
     * @param AdditionalDoc[] $docsRelacionados
     * @return Despatch
     */
    public function setDocsRelacionados(?array $docsRelacionados): Despatch
    {
        $this->docsRelacionados = $docsRelacionados;

        return $this;
    }

    /**
     * @return DespatchDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param DespatchDetail[] $items
     *
     * @return Despatch
     */
    public function setItems(?array $items): Despatch
    {
        $this->items = $items;

        return $this;
    }

    /**
     * Get FileName without extension.
     *
     * @return string
     */
    public function getName(): string
    {
        $parts = [
            $this->emisor->getRuc(),
            $this->getTipoDoc(), // 09
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
