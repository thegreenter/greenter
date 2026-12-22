<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 08/08/2017
 * Time: 10:47 AM.
 */

declare(strict_types=1);

namespace Greenter\Model\Retention;

use DateTimeInterface;

/**
 * Class RetentionDetail.
 */
class RetentionDetail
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
    private ?string $numero = null;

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
    private ?float $total = null;

    /**
     * Moneda del docoumento relacionado.
     *
     * @var string
     */
    private ?string $moneda = null;

    /**
     * Datos del Pago (cac:Payment, máximo uno por documento relacionado).
     *
     * @var Payment
     */
    private ?Payment $pago = null;

    /**
     * Fecha de Retención.
     *
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fechaRetencion = null;

    /**
     * Importe retenido.
     *
     * @var float
     */
    private ?float $retenido = null;

    /**
     * Importe total a pagar (neto).
     *
     * @var float
     */
    private ?float $netoPagar = null;

    /**
     * @var ExchangeRate
     */
    private ?ExchangeRate $tipoCambio = null;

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
     * @return RetentionDetail
     */
    public function setTipoDoc(?string $tipoDoc): RetentionDetail
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumero(): ?string
    {
        return $this->numero;
    }

    /**
     * @param string $numero
     *
     * @return RetentionDetail
     */
    public function setNumero(?string $numero): RetentionDetail
    {
        $this->numero = $numero;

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
     * @return RetentionDetail
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): RetentionDetail
    {
        $this->fechaEmision = $fechaEmision;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotal(): ?float
    {
        return $this->total;
    }

    /**
     * @param float $total
     *
     * @return RetentionDetail
     */
    public function setTotal(?float $total): RetentionDetail
    {
        $this->total = $total;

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
     * @return RetentionDetail
     */
    public function setMoneda(?string $moneda): RetentionDetail
    {
        $this->moneda = $moneda;

        return $this;
    }

    /**
     * @return Payment
     */
    public function getPago(): ?Payment
    {
        return $this->pago;
    }

    /**
     * @param Payment $pago
     *
     * @return RetentionDetail
     */
    public function setPago(?Payment $pago): RetentionDetail
    {
        $this->pago = $pago;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFechaRetencion(): ?DateTimeInterface
    {
        return $this->fechaRetencion;
    }

    /**
     * @param DateTimeInterface $fechaRetencion
     *
     * @return RetentionDetail
     */
    public function setFechaRetencion(?DateTimeInterface $fechaRetencion): RetentionDetail
    {
        $this->fechaRetencion = $fechaRetencion;

        return $this;
    }

    /**
     * @return float
     */
    public function getRetenido(): ?float
    {
        return $this->retenido;
    }

    /**
     * @param float $retenido
     *
     * @return RetentionDetail
     */
    public function setRetenido(?float $retenido): RetentionDetail
    {
        $this->retenido = $retenido;

        return $this;
    }

    /**
     * @return float
     */
    public function getNetoPagar(): ?float
    {
        return $this->netoPagar;
    }

    /**
     * @param float $netoPagar
     *
     * @return RetentionDetail
     */
    public function setNetoPagar(?float $netoPagar): RetentionDetail
    {
        $this->netoPagar = $netoPagar;

        return $this;
    }

    /**
     * @return ExchangeRate
     */
    public function getTipoCambio(): ?ExchangeRate
    {
        return $this->tipoCambio;
    }

    /**
     * @param ExchangeRate $tipoCambio
     *
     * @return RetentionDetail
     */
    public function setTipoCambio(?ExchangeRate $tipoCambio): RetentionDetail
    {
        $this->tipoCambio = $tipoCambio;

        return $this;
    }
}
