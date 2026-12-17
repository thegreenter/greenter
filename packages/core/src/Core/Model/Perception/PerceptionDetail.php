<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 11:28 AM.
 */

declare(strict_types=1);

namespace Greenter\Model\Perception;

use DateTimeInterface;
use Greenter\Model\Retention\Exchange;
use Greenter\Model\Retention\Payment;

/**
 * Class PerceptionDetail.
 */
class PerceptionDetail
{
    /**
     * Tipo de documento Relacionado.
     *
     * @var string
     */
    private ?string $tipoDoc = null;

    /**
     * Numero del documento relacionado (Serie-Correlativo).
     *
     * @var string
     */
    private ?string $numDoc = null;

    /**
     * Fecha de Emision del documento relacionado.
     *
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fechaEmision = null;

    /**
     * Importe total documento Relacionado.
     *
     * @var float
     */
    private ?float $impTotal = null;

    /**
     * Moneda del docoumento relacionado.
     *
     * @var string
     */
    private ?string $moneda = null;

    /**
     * Datos del Cobro (cac:Payment, máximo uno por documento relacionado).
     *
     * @var Payment
     */
    private ?Payment $cobro = null;

    /**
     * Fecha de Retención.
     *
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fechaPercepcion = null;

    /**
     * Importe Percibido.
     *
     * @var float
     */
    private ?float $impPercibido = null;

    /**
     * Importe total a cobrar (neto).
     *
     * @var float
     */
    private ?float $impCobrar = null;

    /**
     * @var Exchange
     */
    private ?Exchange $tipoCambio = null;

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
     * @return PerceptionDetail
     */
    public function setTipoDoc(?string $tipoDoc): PerceptionDetail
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
     * @return PerceptionDetail
     */
    public function setNumDoc(?string $numDoc): PerceptionDetail
    {
        $this->numDoc = $numDoc;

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
     * @return PerceptionDetail
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): PerceptionDetail
    {
        $this->fechaEmision = $fechaEmision;

        return $this;
    }

    /**
     * @return float
     */
    public function getImpTotal(): ?float
    {
        return $this->impTotal;
    }

    /**
     * @param float $impTotal
     *
     * @return PerceptionDetail
     */
    public function setImpTotal(?float $impTotal): PerceptionDetail
    {
        $this->impTotal = $impTotal;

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
     * @return PerceptionDetail
     */
    public function setMoneda(?string $moneda): PerceptionDetail
    {
        $this->moneda = $moneda;

        return $this;
    }

    /**
     * @return Payment
     */
    public function getCobro(): ?Payment
    {
        return $this->cobro;
    }

    /**
     * @param Payment $cobro
     *
     * @return PerceptionDetail
     */
    public function setCobro(?Payment $cobro): PerceptionDetail
    {
        $this->cobro = $cobro;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFechaPercepcion(): ?DateTimeInterface
    {
        return $this->fechaPercepcion;
    }

    /**
     * @param DateTimeInterface $fechaPercepcion
     *
     * @return PerceptionDetail
     */
    public function setFechaPercepcion(?DateTimeInterface $fechaPercepcion): PerceptionDetail
    {
        $this->fechaPercepcion = $fechaPercepcion;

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
     * @return PerceptionDetail
     */
    public function setImpPercibido(?float $impPercibido): PerceptionDetail
    {
        $this->impPercibido = $impPercibido;

        return $this;
    }

    /**
     * @return float
     */
    public function getImpCobrar(): ?float
    {
        return $this->impCobrar;
    }

    /**
     * @param float $impCobrar
     *
     * @return PerceptionDetail
     */
    public function setImpCobrar(?float $impCobrar): PerceptionDetail
    {
        $this->impCobrar = $impCobrar;

        return $this;
    }

    /**
     * @return Exchange
     */
    public function getTipoCambio(): ?Exchange
    {
        return $this->tipoCambio;
    }

    /**
     * @param Exchange $tipoCambio
     *
     * @return PerceptionDetail
     */
    public function setTipoCambio(?Exchange $tipoCambio): PerceptionDetail
    {
        $this->tipoCambio = $tipoCambio;

        return $this;
    }
}
