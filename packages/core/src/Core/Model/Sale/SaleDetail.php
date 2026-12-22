<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 21:05.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class SaleDetail.
 */
class SaleDetail
{
    /**
     * Codigo unidad de Medida.
     *
     * @var string
     */
    private ?string $unidad = null;
    /**
     * Cantidad de unidades por ítem.
     *
     * @var float
     */
    private ?float $cantidad = null;

    /**
     * @var string
     */
    private ?string $codigo = null;

    /**
     * Codigo de Producto - SUNAT.
     *
     * @var string
     */
    private ?string $codSunat = null;

    /**
     * Código de producto GS1.
     *
     * @var string
     */
    private ?string $gtin = null;

    /**
     * Descripcion del Producto.
     *
     * @var string
     */
    private ?string $descripcion = null;

    /**
     * Monto del valor unitario (PrecioUnitario SIN IGV).
     *
     * @var float
     */
    private ?float $valorUnitario = null;

    /**
     * @var Charge[]
     */
    private ?array $cargos = null;
    /**
     * @var Charge[]
     */
    private ?array $descuentos = null;
    /**
     * @var float
     */
    private ?float $baseIgv = null;

    /**
     * @var float
     */
    private ?float $porcentajeIgv = null;

    /**
     * @var float
     */
    private ?float $igv = null;

    /**
     * @var string
     */
    private ?string $afectacionIgv = null;

    /**
     * @var float
     */
    private ?float $baseIsc = null;

    /**
     * @var float
     */
    private ?float $porcentajeIsc = null;
    /**
     * @var float
     */
    private ?float $isc = null;

    /**
     * @var string
     */
    private ?string $sistemaIsc = null;

    /**
     * @var float
     */
    private ?float $baseOtros = null;
    /**
     * @var float
     */
    private ?float $porcentajeOtros = null;
    /**
     * @var float
     */
    private ?float $otrosTributos = null;
    /**
     * @var float
     */
    private ?float $icbper = null;
    /**
     * @var float
     */
    private ?float $factorIcbper = 0.50;
    /**
     * @var float
     */
    private ?float $totalImpuestos = null;

    /**
     * Precio de venta unitario por item.
     *
     * @var float
     */
    private ?float $precioUnitario = null;

    /**
     * Valor de venta por ítem. (Total).
     *
     * @var float
     */
    private ?float $valorVenta = null;

    /**
     * Valor referencial unitario por ítem en
     * operaciones no onerosas (gratuita).
     *
     * @var float
     */
    private ?float $valorGratuito = null;

    /**
     * @var DetailAttribute[]
     */
    private ?array $atributos = null;

    /**
     * Detracción del servicio de transporte de carga (tipo de operación 1004).
     *
     * @var TransporteCarga|null
     */
    private ?TransporteCarga $transporteCarga = null;

    /**
     * @return string
     */
    public function getUnidad(): ?string
    {
        return $this->unidad;
    }

    /**
     * @param string $unidad
     *
     * @return SaleDetail
     */
    public function setUnidad(?string $unidad): SaleDetail
    {
        $this->unidad = $unidad;

        return $this;
    }

    /**
     * @return float
     */
    public function getCantidad(): ?float
    {
        return $this->cantidad;
    }

    /**
     * @param float $cantidad
     *
     * @return SaleDetail
     */
    public function setCantidad(?float $cantidad): SaleDetail
    {
        $this->cantidad = $cantidad;

        return $this;
    }

    /**
     * @return string
     */
    public function getCodigo(): ?string
    {
        return $this->codigo;
    }

    /**
     * @param string $codigo
     *
     * @return SaleDetail
     */
    public function setCodigo(?string $codigo): SaleDetail
    {
        $this->codigo = $codigo;

        return $this;
    }

    /**
     * @return string
     */
    public function getCodSunat(): ?string
    {
        return $this->codSunat;
    }

    /**
     * @param string $codSunat
     *
     * @return SaleDetail
     */
    public function setCodSunat(?string $codSunat): SaleDetail
    {
        $this->codSunat = $codSunat;

        return $this;
    }

    /**
     * @return string
     */
    public function getGtin(): ?string
    {
        return $this->gtin;
    }

    /**
     * @param string $gtin
     *
     * @return SaleDetail
     */
    public function setGtin(?string $gtin): SaleDetail
    {
        $this->gtin = $gtin;

        return $this;
    }

    /**
     * @return string
     */
    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    /**
     * @param string $descripcion
     *
     * @return SaleDetail
     */
    public function setDescripcion(?string $descripcion): SaleDetail
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    /**
     * @return float
     */
    public function getValorUnitario(): ?float
    {
        return $this->valorUnitario;
    }

    /**
     * @param float $valorUnitario
     *
     * @return SaleDetail
     */
    public function setValorUnitario(?float $valorUnitario): SaleDetail
    {
        $this->valorUnitario = $valorUnitario;

        return $this;
    }

    /**
     * @return Charge[]
     */
    public function getCargos(): ?array
    {
        return $this->cargos;
    }

    /**
     * @param Charge[] $cargos
     *
     * @return SaleDetail
     */
    public function setCargos(?array $cargos): SaleDetail
    {
        $this->cargos = $cargos;

        return $this;
    }

    /**
     * @return Charge[]
     */
    public function getDescuentos(): ?array
    {
        return $this->descuentos;
    }

    /**
     * @param Charge[] $descuentos
     *
     * @return SaleDetail
     */
    public function setDescuentos(?array $descuentos): SaleDetail
    {
        $this->descuentos = $descuentos;

        return $this;
    }

    /**
     * @return float
     */
    public function getBaseIgv(): ?float
    {
        return $this->baseIgv;
    }

    /**
     * @param float $baseIgv
     *
     * @return SaleDetail
     */
    public function setBaseIgv(?float $baseIgv): SaleDetail
    {
        $this->baseIgv = $baseIgv;

        return $this;
    }

    /**
     * @return float
     */
    public function getPorcentajeIgv(): ?float
    {
        return $this->porcentajeIgv;
    }

    /**
     * @param float $porcentajeIgv
     *
     * @return SaleDetail
     */
    public function setPorcentajeIgv(?float $porcentajeIgv): SaleDetail
    {
        $this->porcentajeIgv = $porcentajeIgv;

        return $this;
    }

    /**
     * @return float
     */
    public function getIgv(): ?float
    {
        return $this->igv;
    }

    /**
     * @param float $igv
     *
     * @return SaleDetail
     */
    public function setIgv(?float $igv): SaleDetail
    {
        $this->igv = $igv;

        return $this;
    }

    /**
     * @return string
     */
    public function getAfectacionIgv(): ?string
    {
        return $this->afectacionIgv;
    }

    /**
     * @param string $afectacionIgv
     *
     * @return SaleDetail
     */
    public function setAfectacionIgv(?string $afectacionIgv): SaleDetail
    {
        $this->afectacionIgv = $afectacionIgv;

        return $this;
    }

    /**
     * @return float
     */
    public function getBaseIsc(): ?float
    {
        return $this->baseIsc;
    }

    /**
     * @param float $baseIsc
     *
     * @return SaleDetail
     */
    public function setBaseIsc(?float $baseIsc): SaleDetail
    {
        $this->baseIsc = $baseIsc;

        return $this;
    }

    /**
     * @return float
     */
    public function getPorcentajeIsc(): ?float
    {
        return $this->porcentajeIsc;
    }

    /**
     * @param float $porcentajeIsc
     *
     * @return SaleDetail
     */
    public function setPorcentajeIsc(?float $porcentajeIsc): SaleDetail
    {
        $this->porcentajeIsc = $porcentajeIsc;

        return $this;
    }

    /**
     * @return float
     */
    public function getIsc(): ?float
    {
        return $this->isc;
    }

    /**
     * @param float $isc
     *
     * @return SaleDetail
     */
    public function setIsc(?float $isc): SaleDetail
    {
        $this->isc = $isc;

        return $this;
    }

    /**
     * @return string
     */
    public function getSistemaIsc(): ?string
    {
        return $this->sistemaIsc;
    }

    /**
     * @param string $sistemaIsc
     *
     * @return SaleDetail
     */
    public function setSistemaIsc(?string $sistemaIsc): SaleDetail
    {
        $this->sistemaIsc = $sistemaIsc;

        return $this;
    }

    /**
     * @return float
     */
    public function getBaseOtros(): ?float
    {
        return $this->baseOtros;
    }

    /**
     * @param float $baseOtros
     *
     * @return SaleDetail
     */
    public function setBaseOtros(?float $baseOtros): SaleDetail
    {
        $this->baseOtros = $baseOtros;

        return $this;
    }

    /**
     * @return float
     */
    public function getPorcentajeOtros(): ?float
    {
        return $this->porcentajeOtros;
    }

    /**
     * @param float $porcentajeOtros
     *
     * @return SaleDetail
     */
    public function setPorcentajeOtros(?float $porcentajeOtros): SaleDetail
    {
        $this->porcentajeOtros = $porcentajeOtros;

        return $this;
    }

    /**
     * @return float
     */
    public function getOtrosTributos(): ?float
    {
        return $this->otrosTributos;
    }

    /**
     * @param float $otrosTributos
     *
     * @return SaleDetail
     */
    public function setOtrosTributos(?float $otrosTributos): SaleDetail
    {
        $this->otrosTributos = $otrosTributos;

        return $this;
    }

    /**
     * @return float
     */
    public function getIcbper(): ?float
    {
        return $this->icbper;
    }

    /**
     * @param float $icbper
     *
     * @return SaleDetail
     */
    public function setIcbper(?float $icbper): SaleDetail
    {
        $this->icbper = $icbper;

        return $this;
    }

    /**
     * @return float
     */
    public function getFactorIcbper(): ?float
    {
        return $this->factorIcbper;
    }

    /**
     * @param float $factorIcbper
     *
     * @return SaleDetail
     */
    public function setFactorIcbper(?float $factorIcbper): SaleDetail
    {
        $this->factorIcbper = $factorIcbper;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalImpuestos(): ?float
    {
        return $this->totalImpuestos;
    }

    /**
     * @param float $totalImpuestos
     *
     * @return SaleDetail
     */
    public function setTotalImpuestos(?float $totalImpuestos): SaleDetail
    {
        $this->totalImpuestos = $totalImpuestos;

        return $this;
    }

    /**
     * @return float
     */
    public function getPrecioUnitario(): ?float
    {
        return $this->precioUnitario;
    }

    /**
     * @param float $precioUnitario
     *
     * @return SaleDetail
     */
    public function setPrecioUnitario(?float $precioUnitario): SaleDetail
    {
        $this->precioUnitario = $precioUnitario;

        return $this;
    }

    /**
     * @return float
     */
    public function getValorVenta(): ?float
    {
        return $this->valorVenta;
    }

    /**
     * @param float $valorVenta
     *
     * @return SaleDetail
     */
    public function setValorVenta(?float $valorVenta): SaleDetail
    {
        $this->valorVenta = $valorVenta;

        return $this;
    }

    /**
     * @return float
     */
    public function getValorGratuito(): ?float
    {
        return $this->valorGratuito;
    }

    /**
     * @param float $valorGratuito
     *
     * @return SaleDetail
     */
    public function setValorGratuito(?float $valorGratuito): SaleDetail
    {
        $this->valorGratuito = $valorGratuito;

        return $this;
    }

    /**
     * @return DetailAttribute[]
     */
    public function getAtributos(): ?array
    {
        return $this->atributos;
    }

    /**
     * @param DetailAttribute[] $atributos
     *
     * @return SaleDetail
     */
    public function setAtributos(?array $atributos): SaleDetail
    {
        $this->atributos = $atributos;

        return $this;
    }

    /**
     * @return TransporteCarga|null
     */
    public function getTransporteCarga(): ?TransporteCarga
    {
        return $this->transporteCarga;
    }

    /**
     * @param TransporteCarga|null $transporteCarga
     *
     * @return SaleDetail
     */
    public function setTransporteCarga(?TransporteCarga $transporteCarga): SaleDetail
    {
        $this->transporteCarga = $transporteCarga;

        return $this;
    }
}
