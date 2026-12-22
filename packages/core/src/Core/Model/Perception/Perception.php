<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 11:38 AM.
 */

declare(strict_types=1);

namespace Greenter\Model\Perception;

use DateTimeInterface;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;

/**
 * Class Perception.
 */
class Perception implements DocumentInterface
{
    /**
     * Serie del Documento (ejem: P001).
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
    private ?Client $cliente = null;

    /**
     * @var string
     */
    private ?string $regimen = null;

    /**
     * @var float
     */
    private ?float $tasa = null;

    /**
     * Importe total Percibido.
     *
     * @var float
     */
    private ?float $totalPercibido = null;

    /**
     * Importe total Cobrado.
     *
     * @var float
     */
    private ?float $totalCobrado = null;

    /**
     * @var string
     */
    private ?string $observacion = null;

    /**
     * Monto de redondeo del importe total cobrado (cbc:PayableRoundingAmount).
     *
     * Valor absoluto no mayor a 1 (regla 3303).
     *
     * @var float|null
     */
    private ?float $redondeo = null;

    /**
     * Indicador excepcional.
     *
     * Campo 7 de la hoja «Percepciones1_0» de las Reglas de validación de SUNAT
     * (actualizado al 26.08.2026, https://cpe.sunat.gob.pe/guias-y-manuales).
     * Código de excepción; actualmente el único valor admitido es '01' - emisión
     * excepcional (regla 3322). Cuando se consigna, el comprobante solo puede
     * llevar un documento relacionado (3323) y ese documento debe ser una
     * factura (3324).
     *
     * @var string|null
     */
    private ?string $indExcepcional = null;

    /**
     * Dato del Comprobante relacionado.
     *
     * @var PerceptionDetail[]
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
     * @return Perception
     */
    public function setSerie(?string $serie): Perception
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
     * @return Perception
     */
    public function setCorrelativo(?string $correlativo): Perception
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
     * @return Perception
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): Perception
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
     * @return Perception
     */
    public function setEmisor(?Company $emisor): Perception
    {
        $this->emisor = $emisor;

        return $this;
    }

    /**
     * @return Client
     */
    public function getCliente(): ?Client
    {
        return $this->cliente;
    }

    /**
     * @param Client $cliente
     *
     * @return Perception
     */
    public function setCliente(?Client $cliente): Perception
    {
        $this->cliente = $cliente;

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
     * @return Perception
     */
    public function setRegimen(?string $regimen): Perception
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
     * @return Perception
     */
    public function setTasa(?float $tasa): Perception
    {
        $this->tasa = $tasa;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalPercibido(): ?float
    {
        return $this->totalPercibido;
    }

    /**
     * @param float $totalPercibido
     *
     * @return Perception
     */
    public function setTotalPercibido(?float $totalPercibido): Perception
    {
        $this->totalPercibido = $totalPercibido;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalCobrado(): ?float
    {
        return $this->totalCobrado;
    }

    /**
     * @param float $totalCobrado
     *
     * @return Perception
     */
    public function setTotalCobrado(?float $totalCobrado): Perception
    {
        $this->totalCobrado = $totalCobrado;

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
     * @return Perception
     */
    public function setObservacion(?string $observacion): Perception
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
     * @return Perception
     */
    public function setRedondeo(?float $redondeo): Perception
    {
        $this->redondeo = $redondeo;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getIndExcepcional(): ?string
    {
        return $this->indExcepcional;
    }

    /**
     * @param string|null $indExcepcional
     *
     * @return Perception
     */
    public function setIndExcepcional(?string $indExcepcional): Perception
    {
        $this->indExcepcional = $indExcepcional;

        return $this;
    }

    /**
     * @return PerceptionDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param PerceptionDetail[] $items
     *
     * @return Perception
     */
    public function setItems(?array $items): Perception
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
            '40',
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
