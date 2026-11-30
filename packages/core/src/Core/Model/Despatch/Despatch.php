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
use Greenter\Model\Sale\Document;

/**
 * Class Despatch.
 */
class Despatch implements DocumentInterface
{
    /**
     * @var string
     */
    private ?string $version = null;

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
    private ?Company $company = null;
    /**
     * @var Client
     */
    private ?Client $destinatario = null;
    /**
     * Datos del Proveedor. (cuando se ingrese).
     *
     * @var Client
     */
    private ?Client $tercero = null;
    /**
     * Datos del Comprador.
     *
     * @var Client
     */
    private ?Client $comprador = null;
    /**
     * Datos del Remitente. Obligatorio en la guía de remisión transportista (31).
     *
     * @var Client
     */
    private $remitente;
    /**
     * @var Shipment
     */
    private ?Shipment $envio = null;
    /**
     * @var Document
     */
    private ?Document $docBaja = null;
    /**
     * @var Document
     */
    private ?Document $relDoc = null;
    /**
     * @var AdditionalDoc[]
     */
    private ?array $addDocs = null;
    /**
     * @var DespatchDetail[]
     */
    private ?array $details = null;

    /**
     * @return string
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * @param string|null $version
     * @return Despatch
     */
    public function setVersion(?string $version): Despatch
    {
        $this->version = $version;
        return $this;
    }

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
    public function getCompany(): ?Company
    {
        return $this->company;
    }

    /**
     * @param Company $company
     *
     * @return Despatch
     */
    public function setCompany(?Company $company): Despatch
    {
        $this->company = $company;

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
    public function getTercero(): ?Client
    {
        return $this->tercero;
    }

    /**
     * @param Client|null $tercero
     *
     * @return Despatch
     */
    public function setTercero(?Client $tercero): Despatch
    {
        $this->tercero = $tercero;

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
     * @return Client
     */
    public function getRemitente(): ?Client
    {
        return $this->remitente;
    }

    /**
     * @param Client|null $remitente
     *
     * @return Despatch
     */
    public function setRemitente(?Client $remitente): Despatch
    {
        $this->remitente = $remitente;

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
     * @return Document
     */
    public function getDocBaja(): ?Document
    {
        return $this->docBaja;
    }

    /**
     * @deprecated unused
     *
     * @param Document $docBaja
     *
     * @return Despatch
     */
    public function setDocBaja(?Document $docBaja): Despatch
    {
        $this->docBaja = $docBaja;

        return $this;
    }

    /**
     * @return Document
     */
    public function getRelDoc(): ?Document
    {
        return $this->relDoc;
    }

    /**
     * @deprecated use setAddDocs
     *
     * @param Document $relDoc
     *
     * @return Despatch
     */
    public function setRelDoc(?Document $relDoc): Despatch
    {
        $this->relDoc = $relDoc;

        return $this;
    }

    /**
     * @return AdditionalDoc[]
     */
    public function getAddDocs(): ?array
    {
        return $this->addDocs;
    }

    /**
     * @param AdditionalDoc[] $addDocs
     * @return Despatch
     */
    public function setAddDocs(?array $addDocs): Despatch
    {
        $this->addDocs = $addDocs;

        return $this;
    }

    /**
     * @return DespatchDetail[]
     */
    public function getDetails(): ?array
    {
        return $this->details;
    }

    /**
     * @param DespatchDetail[] $details
     *
     * @return Despatch
     */
    public function setDetails(?array $details): Despatch
    {
        $this->details = $details;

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
            $this->company->getRuc(),
            $this->getTipoDoc(), // 09
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
