<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 21:05.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

use DateTimeInterface;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;

/**
 * Invoice 2.1.
 *
 * Class Invoice.
 */
class Invoice extends BaseSale
{
    /**
     * Tipo operacion (Catálogo 51).
     *
     * @var string
     */
    private ?string $tipoOperacion = null;

    /**
     * @var DateTimeInterface
     */
    private ?DateTimeInterface $fechaVencimiento = null;

    /**
     * @var float
     */
    private ?float $otrosDescuentos = null;

    /**
     * @var Charge[]
     */
    private ?array $descuentos = null;

    /**
     * @var Charge[]
     */
    private ?array $cargos = null;

    /**
     * @var float
     */
    private ?float $totalAnticipos = null;

    /**
     * @var SalePerception
     */
    private ?SalePerception $percepcion = null;

    /**
     * @var Prepayment[]
     */
    private ?array $anticipos = null;

    /**
     * @var Detraction
     */
    private ?Detraction $detraccion = null;

    /**
     * @var Client
     */
    private ?Client $vendedor = null;

    /**
     * @var float
     */
    private ?float $valorVenta = null;

    /**
     * @var float
     */
    private ?float $precioVenta = null;

    /**
     * @var string
     */
    private ?string $observacion = null;

    /**
     * @var Address
     */
    private ?Address $direccionEntrega = null;

    /**
     * Dirección en el país o lugar de destino del adquirente (cac:PhysicalLocation):
     * campo 20 de Boleta2_0, ventas a usuarios de Zofratacna.
     *
     * @var Address|null
     */
    private ?Address $direccionDestino = null;

    /**
     * Incoterm (cac:DeliveryTerms/cbc:ID): campo 62 de Factura2_0 y 61 de Boleta2_0.
     *
     * @var string|null
     */
    private ?string $incoterm = null;

    /**
     * Agente de ventas: su tipo y número de documento (cac:AccountingSupplierParty/
     * cac:Party/cac:AgentParty): campos 149 y 150 de Factura2_0 y 78 y 79 de Boleta2_0.
     *
     * @var Client|null
     */
    private ?Client $agenteVentas = null;

    /**
     * Medio de pago (cac:PaymentMeans): campos 158 y 159 de Factura2_0 y 87 y 88 de Boleta2_0.
     *
     * @var MedioPago|null
     */
    private ?MedioPago $medioPago = null;

    /**
     * @return string
     */
    public function getTipoOperacion(): ?string
    {
        return $this->tipoOperacion;
    }

    /**
     * @param string $tipoOperacion
     *
     * @return Invoice
     */
    public function setTipoOperacion(?string $tipoOperacion): Invoice
    {
        $this->tipoOperacion = $tipoOperacion;

        return $this;
    }

    /**
     * @return DateTimeInterface
     */
    public function getFechaVencimiento(): ?DateTimeInterface
    {
        return $this->fechaVencimiento;
    }

    /**
     * @param DateTimeInterface $fechaVencimiento
     *
     * @return Invoice
     */
    public function setFechaVencimiento(?DateTimeInterface $fechaVencimiento): Invoice
    {
        $this->fechaVencimiento = $fechaVencimiento;

        return $this;
    }

    /**
     * @return float
     */
    public function getOtrosDescuentos(): ?float
    {
        return $this->otrosDescuentos;
    }

    /**
     * @param float $otrosDescuentos
     *
     * @return Invoice
     */
    public function setOtrosDescuentos(?float $otrosDescuentos): Invoice
    {
        $this->otrosDescuentos = $otrosDescuentos;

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
     * @return Invoice
     */
    public function setDescuentos(?array $descuentos): Invoice
    {
        $this->descuentos = $descuentos;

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
     * @return Invoice
     */
    public function setCargos(?array $cargos): Invoice
    {
        $this->cargos = $cargos;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalAnticipos(): ?float
    {
        return $this->totalAnticipos;
    }

    /**
     * @param float $totalAnticipos
     *
     * @return Invoice
     */
    public function setTotalAnticipos(?float $totalAnticipos): Invoice
    {
        $this->totalAnticipos = $totalAnticipos;

        return $this;
    }

    /**
     * @return SalePerception
     */
    public function getPercepcion(): ?SalePerception
    {
        return $this->percepcion;
    }

    /**
     * @param SalePerception $percepcion
     *
     * @return Invoice
     */
    public function setPercepcion(?SalePerception $percepcion): Invoice
    {
        $this->percepcion = $percepcion;

        return $this;
    }

    /**
     * @return Prepayment[]
     */
    public function getAnticipos(): ?array
    {
        return $this->anticipos;
    }

    /**
     * @param Prepayment[] $anticipos
     *
     * @return Invoice
     */
    public function setAnticipos(?array $anticipos): Invoice
    {
        $this->anticipos = $anticipos;

        return $this;
    }

    /**
     * @return Detraction
     */
    public function getDetraccion(): ?Detraction
    {
        return $this->detraccion;
    }

    /**
     * @param Detraction $detraccion
     *
     * @return Invoice
     */
    public function setDetraccion(?Detraction $detraccion): Invoice
    {
        $this->detraccion = $detraccion;

        return $this;
    }

    /**
     * @return Client
     */
    public function getVendedor(): ?Client
    {
        return $this->vendedor;
    }

    /**
     * @param Client $vendedor
     *
     * @return Invoice
     */
    public function setVendedor(?Client $vendedor): Invoice
    {
        $this->vendedor = $vendedor;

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
     * @return Invoice
     */
    public function setValorVenta(?float $valorVenta): Invoice
    {
        $this->valorVenta = $valorVenta;

        return $this;
    }

    /**
     * @return float
     */
    public function getPrecioVenta(): ?float
    {
        return $this->precioVenta;
    }

    /**
     * @param float $precioVenta
     *
     * @return Invoice
     */
    public function setPrecioVenta(?float $precioVenta): Invoice
    {
        $this->precioVenta = $precioVenta;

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
     * @return Invoice
     */
    public function setObservacion(?string $observacion): Invoice
    {
        $this->observacion = $observacion;

        return $this;
    }

    /**
     * @return Address
     */
    public function getDireccionEntrega(): ?Address
    {
        return $this->direccionEntrega;
    }

    /**
     * @param Address $direccionEntrega
     *
     * @return Invoice
     */
    public function setDireccionEntrega(?Address $direccionEntrega): Invoice
    {
        $this->direccionEntrega = $direccionEntrega;

        return $this;
    }

    /**
     * @return Address|null
     */
    public function getDireccionDestino(): ?Address
    {
        return $this->direccionDestino;
    }

    /**
     * @param Address|null $direccionDestino
     *
     * @return Invoice
     */
    public function setDireccionDestino(?Address $direccionDestino): Invoice
    {
        $this->direccionDestino = $direccionDestino;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getIncoterm(): ?string
    {
        return $this->incoterm;
    }

    /**
     * Incoterm de la operación (FOB, CIF, EXW...), an3.
     *
     * @param string|null $incoterm
     *
     * @return Invoice
     */
    public function setIncoterm(?string $incoterm): Invoice
    {
        $this->incoterm = $incoterm;

        return $this;
    }

    /**
     * @return Client|null
     */
    public function getAgenteVentas(): ?Client
    {
        return $this->agenteVentas;
    }

    /**
     * Agente de ventas, del que solo se declaran el tipo y el número de documento.
     *
     * @param Client|null $agenteVentas
     *
     * @return Invoice
     */
    public function setAgenteVentas(?Client $agenteVentas): Invoice
    {
        $this->agenteVentas = $agenteVentas;

        return $this;
    }

    /**
     * @return MedioPago|null
     */
    public function getMedioPago(): ?MedioPago
    {
        return $this->medioPago;
    }

    /**
     * @param MedioPago|null $medioPago
     *
     * @return Invoice
     */
    public function setMedioPago(?MedioPago $medioPago): Invoice
    {
        $this->medioPago = $medioPago;

        return $this;
    }
}
