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
    private ?Company $company = null;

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
     * Importe total Percibido.
     *
     * @var float
     */
    private ?float $impPercibido = null;

    /**
     * Importe total Cobrado.
     *
     * @var float
     */
    private ?float $impCobrado = null;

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
    private ?array $details = null;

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
    public function getCompany(): ?Company
    {
        return $this->company;
    }

    /**
     * @param Company $company
     *
     * @return Perception
     */
    public function setCompany(?Company $company): Perception
    {
        $this->company = $company;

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
     * @return Perception
     */
    public function setProveedor(?Client $proveedor): Perception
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
    public function getImpPercibido(): ?float
    {
        return $this->impPercibido;
    }

    /**
     * @param float $impPercibido
     *
     * @return Perception
     */
    public function setImpPercibido(?float $impPercibido): Perception
    {
        $this->impPercibido = $impPercibido;

        return $this;
    }

    /**
     * @return float
     */
    public function getImpCobrado(): ?float
    {
        return $this->impCobrado;
    }

    /**
     * @param float $impCobrado
     *
     * @return Perception
     */
    public function setImpCobrado(?float $impCobrado): Perception
    {
        $this->impCobrado = $impCobrado;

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
    public function getDetails(): ?array
    {
        return $this->details;
    }

    /**
     * @param PerceptionDetail[] $details
     *
     * @return Perception
     */
    public function setDetails(?array $details): Perception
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
            '40',
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
