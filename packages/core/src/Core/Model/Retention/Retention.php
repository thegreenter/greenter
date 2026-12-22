<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 10:37 AM.
 */

declare(strict_types=1);

namespace Greenter\Model\Retention;

use DateTimeInterface;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;

/**
 * Class Retention.
 */
class Retention implements DocumentInterface
{
    /**
     * Serie del Documento (ejem: R001).
     *
     * @var string
     */
    private ?string $serie = null;

    /**
     * @var string
     */
    private ?string $correlativo = null;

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
    private ?Client $proveedor = null;

    /**
     * @var string
     */
    private ?string $regimen = null;

    /**
     * @var float
     */
    private ?float $tasa = null;

    /**
     * Importe total Retenido.
     *
     * @var float
     */
    private ?float $totalRetenido = null;

    /**
     * Importe total Pagado.
     *
     * @var float
     */
    private ?float $totalPagado = null;

    /**
     * @var string
     */
    private ?string $observacion = null;

    /**
     * Monto de redondeo del importe total pagado (cbc:PayableRoundingAmount).
     *
     * Valor absoluto no mayor a 1 (regla 3303).
     *
     * @var float|null
     */
    private ?float $redondeo = null;

    /**
     * Dato del Comprobante relacionado.
     *
     * @var RetentionDetail[]
     */
    private ?array $items = null;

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
     * @return Retention
     */
    public function setSerie(?string $serie): Retention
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
     * @return Retention
     */
    public function setCorrelativo(?string $correlativo): Retention
    {
        $this->correlativo = $correlativo;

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
     * @return Retention
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): Retention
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
     * @return Retention
     */
    public function setEmisor(?Company $emisor): Retention
    {
        $this->emisor = $emisor;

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
     * @param Client $proveedor
     *
     * @return Retention
     */
    public function setProveedor(?Client $proveedor): Retention
    {
        $this->proveedor = $proveedor;

        return $this;
    }

    /**
     * @return string
     */
    public function getRegimen(): ?string
    {
        return $this->regimen;
    }

    /**
     * @param string $regimen
     *
     * @return Retention
     */
    public function setRegimen(?string $regimen): Retention
    {
        $this->regimen = $regimen;

        return $this;
    }

    /**
     * @return float
     */
    public function getTasa(): ?float
    {
        return $this->tasa;
    }

    /**
     * @param float $tasa
     *
     * @return Retention
     */
    public function setTasa(?float $tasa): Retention
    {
        $this->tasa = $tasa;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalRetenido(): ?float
    {
        return $this->totalRetenido;
    }

    /**
     * @param float $totalRetenido
     *
     * @return Retention
     */
    public function setTotalRetenido(?float $totalRetenido): Retention
    {
        $this->totalRetenido = $totalRetenido;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalPagado(): ?float
    {
        return $this->totalPagado;
    }

    /**
     * @param float $totalPagado
     *
     * @return Retention
     */
    public function setTotalPagado(?float $totalPagado): Retention
    {
        $this->totalPagado = $totalPagado;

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
     * @return Retention
     */
    public function setObservacion(?string $observacion): Retention
    {
        $this->observacion = $observacion;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getRedondeo(): ?float
    {
        return $this->redondeo;
    }

    /**
     * @param float|null $redondeo
     *
     * @return Retention
     */
    public function setRedondeo(?float $redondeo): Retention
    {
        $this->redondeo = $redondeo;

        return $this;
    }

    /**
     * @return RetentionDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param RetentionDetail[] $items
     *
     * @return Retention
     */
    public function setItems(?array $items): Retention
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
            '20',
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
