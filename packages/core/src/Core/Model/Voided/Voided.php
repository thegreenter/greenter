<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 22:00.
 */

declare(strict_types=1);

namespace Greenter\Model\Voided;

use DateTimeInterface;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\TimezonePeTrait;

/**
 * Class Voided.
 */
class Voided implements DocumentInterface
{
    use TimezonePeTrait;

    /**
     * @var string
     */
    protected ?string $correlativo = null;

    /**
     * Fecha de generación de los documentos a dar baja.
     *
     * @var DateTimeInterface
     */
    protected ?DateTimeInterface $fechaDocumentos = null;

    /**
     * Fecha de generación de la comunicación.
     *
     * @var DateTimeInterface
     */
    protected ?DateTimeInterface $fechaEmision = null;

    /**
     * @var Company
     */
    protected ?Company $emisor = null;

    /**
     * @var VoidedDetail[]
     */
    protected ?array $items = null;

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
     * @return $this
     */
    public function setCorrelativo(?string $correlativo): Voided
    {
        $this->correlativo = $correlativo;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFechaDocumentos(): ?DateTimeInterface
    {
        return $this->fechaDocumentos;
    }

    /**
     * @param DateTimeInterface $fechaDocumentos
     *
     * @return $this
     */
    public function setFechaDocumentos(?DateTimeInterface $fechaDocumentos): Voided
    {
        $this->fechaDocumentos = $fechaDocumentos;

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
     * @return $this
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): Voided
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
     * @return $this
     */
    public function setEmisor(?Company $emisor): Voided
    {
        $this->emisor = $emisor;

        return $this;
    }

    /**
     * @return VoidedDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param VoidedDetail[] $items
     *
     * @return $this
     */
    public function setItems(?array $items): Voided
    {
        $this->items = $items;

        return $this;
    }

    /**
     * Get Id XML.
     *
     * @return string
     */
    public function getXmlId(): string
    {
        $fecComunicacionPe = $this->getDateWithTimezone($this->fechaEmision);
        $parts = [
            'RA',
            $fecComunicacionPe->format('Ymd'),
            $this->correlativo,
        ];

        return join('-', $parts);
    }

    /**
     * Get FileName without extension.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->emisor->getRuc().'-'.$this->getXmlId();
    }
}
