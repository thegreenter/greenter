<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 21:59.
 */

declare(strict_types=1);

namespace Greenter\Model\Summary;

use DateTimeInterface;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\TimezonePeTrait;

/**
 * Class Summary.
 */
class Summary implements DocumentInterface
{
    use TimezonePeTrait;

    /**
     * @var string
     */
    protected ?string $correlativo = null;

    /**
     * Fecha de generación de los documentos a enviar en el resumen.
     *
     * @var DateTimeInterface
     */
    protected ?DateTimeInterface $fechaDocumentos = null;

    /**
     * Fecha de generación del resumen.
     *
     * @var DateTimeInterface
     */
    protected ?DateTimeInterface $fechaEmision = null;

    /**
     * @var string
     */
    protected ?string $moneda = 'PEN';

    /**
     * @var Company
     */
    protected ?Company $emisor = null;

    /**
     * @var SummaryDetail[]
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
     * @return Summary
     */
    public function setCorrelativo(?string $correlativo): Summary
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
     * @return Summary
     */
    public function setFechaDocumentos(?DateTimeInterface $fechaDocumentos): Summary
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
     * @return Summary
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): Summary
    {
        $this->fechaEmision = $fechaEmision;

        return $this;
    }

    /**
     * @return string
     */
    public function getMoneda(): ?string
    {
        return $this->moneda;
    }

    /**
     * @param string $moneda
     *
     * @return Summary
     */
    public function setMoneda(?string $moneda): Summary
    {
        $this->moneda = $moneda;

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
     * @return Summary
     */
    public function setEmisor(?Company $emisor): Summary
    {
        $this->emisor = $emisor;

        return $this;
    }

    /**
     * @return SummaryDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param SummaryDetail[] $items
     *
     * @return Summary
     */
    public function setItems(?array $items): Summary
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
        $fecResumenPe = $this->getDateWithTimezone($this->fechaEmision);
        $parts = [
            'RC',
            $fecResumenPe->format('Ymd'),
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
