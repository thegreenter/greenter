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
use Greenter\Model\Retention\ExchangeRate;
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
    private ?float $percibido = null;

    /**
     * Importe total a cobrar (neto).
     *
     * @var float
     */
    private ?float $netoCobrar = null;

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
    public function getNumero(): ?string
    {
        return $this->numero;
    }

    /**
     * @param string $numero
     *
     * @return PerceptionDetail
     */
    public function setNumero(?string $numero): PerceptionDetail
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
    public function getTotal(): ?float
    {
        return $this->total;
    }

    /**
     * @param float $total
     *
     * @return PerceptionDetail
     */
    public function setTotal(?float $total): PerceptionDetail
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
    public function getPercibido(): ?float
    {
        return $this->percibido;
    }

    /**
     * @param float $percibido
     *
     * @return PerceptionDetail
     */
    public function setPercibido(?float $percibido): PerceptionDetail
    {
        $this->percibido = $percibido;

        return $this;
    }

    /**
     * @return float
     */
    public function getNetoCobrar(): ?float
    {
        return $this->netoCobrar;
    }

    /**
     * @param float $netoCobrar
     *
     * @return PerceptionDetail
     */
    public function setNetoCobrar(?float $netoCobrar): PerceptionDetail
    {
        $this->netoCobrar = $netoCobrar;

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
     * @return PerceptionDetail
     */
    public function setTipoCambio(?ExchangeRate $tipoCambio): PerceptionDetail
    {
        $this->tipoCambio = $tipoCambio;

        return $this;
    }
}
