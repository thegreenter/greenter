<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 17/07/2017
 * Time: 23:26.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

use DateTimeInterface;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;

/**
 * Class BaseSale.
 */
class BaseSale implements DocumentInterface
{
    /**
     * @var string
     */
    protected ?string $tipoDoc = null;

    /**
     * @var string
     */
    protected ?string $serie = null;

    /**
     * @var string
     */
    protected ?string $correlativo = null;

    /**
     * @var DateTimeInterface
     */
    protected ?DateTimeInterface $fechaEmision = null;

    /**
     * @var Company
     */
    protected ?Company $emisor = null;

    /**
     * @var Client
     */
    protected ?Client $cliente = null;

    /**
     * @var string
     */
    protected ?string $moneda = null;

    /**
     * @var float
     */
    protected ?float $otrosCargos = null;

    /**
     * @var float
     */
    protected ?float $totalGravadas = null;

    /**
     * @var float
     */
    protected ?float $totalInafectas = null;

    /**
     * @var float
     */
    protected ?float $totalExoneradas = null;

    /**
     * @var float
     */
    protected ?float $totalExportacion = null;

    /**
     * @var float
     */
    protected ?float $totalGratuitas = null;

    /**
     * @var float
     */
    protected ?float $igvGratuitas = null;

    /**
     * @var float
     */
    protected ?float $igv = null;

    /**
     * @var float
     */
    protected ?float $baseIvap = null;

    /**
     * @var float
     */
    protected ?float $ivap = null;

    /**
     * @var float
     */
    protected ?float $baseIsc = null;

    /**
     * @var float
     */
    protected ?float $isc = null;

    /**
     * @var float
     */
    protected ?float $baseOtros = null;

    /**
     * @var float
     */
    protected ?float $otrosTributos = null;

    /**
     * @var float
     */
    protected ?float $icbper = null;

    /**
     * @var float
     */
    protected ?float $totalImpuestos = null;

    /**
     * @var float
     */
    protected ?float $redondeo = null;

    /**
     * Importe total de la venta, cesión en uso o del servicio prestado.
     *
     * @var float
     */
    protected ?float $total = null;

    /**
     * @var SaleDetail[]
     */
    protected ?array $items = null;

    /**
     * @var Legend[]
     */
    protected ?array $leyendas = null;

    /**
     * Guias de Remision relacionado (caso de uso en venta itinerante).
     *
     * @var Document[]
     */
    protected ?array $guias = null;

    /**
     * @var Document[]
     */
    protected ?array $docsRelacionados = null;

    /**
     * Orden de Compra relacionado.
     *
     * @var string
     */
    protected ?string $ordenCompra = null;

    /**
     * @var PaymentTerms|null
     */
    protected ?PaymentTerms $formaPago = null;

    /**
     * @var Cuota[]|null
     */
    protected ?array $cuotas = null;

    /**
     * Contrato de colaboración empresarial del que forma parte la operación
     * (cac:ContractDocumentReference).
     *
     * @var Contrato|null
     */
    protected ?Contrato $contrato = null;

    /**
     * Otros participantes asociados a la transacción: tipo y número de
     * documento y razón social (cac:AccountingCustomerParty/.../cac:ShareholderParty).
     *
     * @var Client[]|null
     */
    protected ?array $participantes = null;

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
     * @return $this
     */
    public function setTipoDoc(?string $tipoDoc): self
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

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
     * @return $this
     */
    public function setSerie(?string $serie): self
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
     * @return $this
     */
    public function setCorrelativo(?string $correlativo): self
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
     * @return $this
     */
    public function setFechaEmision(?DateTimeInterface $fechaEmision): self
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
    public function setEmisor(?Company $emisor): self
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
     * @return $this
     */
    public function setCliente(?Client $cliente): self
    {
        $this->cliente = $cliente;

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
     * @return $this
     */
    public function setMoneda(?string $moneda): self
    {
        $this->moneda = $moneda;

        return $this;
    }

    /**
     * @return float
     */
    public function getOtrosCargos(): ?float
    {
        return $this->otrosCargos;
    }

    /**
     * @param float $otrosCargos
     *
     * @return $this
     */
    public function setOtrosCargos(?float $otrosCargos): self
    {
        $this->otrosCargos = $otrosCargos;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalGravadas(): ?float
    {
        return $this->totalGravadas;
    }

    /**
     * @param float $totalGravadas
     *
     * @return $this
     */
    public function setTotalGravadas(?float $totalGravadas): self
    {
        $this->totalGravadas = $totalGravadas;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalInafectas(): ?float
    {
        return $this->totalInafectas;
    }

    /**
     * @param float $totalInafectas
     *
     * @return $this
     */
    public function setTotalInafectas(?float $totalInafectas): self
    {
        $this->totalInafectas = $totalInafectas;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalExoneradas(): ?float
    {
        return $this->totalExoneradas;
    }

    /**
     * @param float $totalExoneradas
     *
     * @return $this
     */
    public function setTotalExoneradas(?float $totalExoneradas): self
    {
        $this->totalExoneradas = $totalExoneradas;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalExportacion(): ?float
    {
        return $this->totalExportacion;
    }

    /**
     * @param float $totalExportacion
     *
     * @return $this
     */
    public function setTotalExportacion(?float $totalExportacion): self
    {
        $this->totalExportacion = $totalExportacion;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotalGratuitas(): ?float
    {
        return $this->totalGratuitas;
    }

    /**
     * @param float $totalGratuitas
     *
     * @return $this
     */
    public function setTotalGratuitas(?float $totalGratuitas): self
    {
        $this->totalGratuitas = $totalGratuitas;

        return $this;
    }

    /**
     * @return float
     */
    public function getIgvGratuitas(): ?float
    {
        return $this->igvGratuitas;
    }

    /**
     * @param float $igvGratuitas
     *
     * @return $this
     */
    public function setIgvGratuitas(?float $igvGratuitas): self
    {
        $this->igvGratuitas = $igvGratuitas;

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
     * @return $this
     */
    public function setIgv(?float $igv): self
    {
        $this->igv = $igv;

        return $this;
    }

    /**
     * @return float
     */
    public function getBaseIvap(): ?float
    {
        return $this->baseIvap;
    }

    /**
     * @param float $baseIvap
     *
     * @return $this
     */
    public function setBaseIvap(?float $baseIvap): self
    {
        $this->baseIvap = $baseIvap;

        return $this;
    }

    /**
     * @return float
     */
    public function getIvap(): ?float
    {
        return $this->ivap;
    }

    /**
     * @param float $ivap
     *
     * @return $this
     */
    public function setIvap(?float $ivap): self
    {
        $this->ivap = $ivap;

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
     * @return $this
     */
    public function setBaseIsc(?float $baseIsc): self
    {
        $this->baseIsc = $baseIsc;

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
     * @return $this
     */
    public function setIsc(?float $isc): self
    {
        $this->isc = $isc;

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
     * @return $this
     */
    public function setBaseOtros(?float $baseOtros): self
    {
        $this->baseOtros = $baseOtros;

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
     * @return $this
     */
    public function setOtrosTributos(?float $otrosTributos): self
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
     * @return $this
     */
    public function setIcbper(?float $icbper): self
    {
        $this->icbper = $icbper;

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
     * @return $this
     */
    public function setTotalImpuestos(?float $totalImpuestos): self
    {
        $this->totalImpuestos = $totalImpuestos;

        return $this;
    }

    /**
     * @return float
     */
    public function getRedondeo(): ?float
    {
        return $this->redondeo;
    }

    /**
     * @param float $redondeo
     *
     * @return $this
     */
    public function setRedondeo(?float $redondeo): self
    {
        $this->redondeo = $redondeo;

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
     * @return $this
     */
    public function setTotal(?float $total): self
    {
        $this->total = $total;

        return $this;
    }

    /**
     * @return SaleDetail[]
     */
    public function getItems(): ?array
    {
        return $this->items;
    }

    /**
     * @param SaleDetail[] $items
     *
     * @return $this
     */
    public function setItems(?array $items): self
    {
        $this->items = $items;

        return $this;
    }

    /**
     * @return Legend[]
     */
    public function getLeyendas(): ?array
    {
        return $this->leyendas;
    }

    /**
     * @param Legend[] $leyendas
     *
     * @return $this
     */
    public function setLeyendas(?array $leyendas): self
    {
        $this->leyendas = $leyendas;

        return $this;
    }

    /**
     * @return Document[]
     */
    public function getGuias(): ?array
    {
        return $this->guias;
    }

    /**
     * @param Document[] $guias
     *
     * @return $this
     */
    public function setGuias(?array $guias): self
    {
        $this->guias = $guias;

        return $this;
    }

    /**
     * @return Document[]
     */
    public function getDocsRelacionados(): ?array
    {
        return $this->docsRelacionados;
    }

    /**
     * @param Document[] $docsRelacionados
     *
     * @return $this
     */
    public function setDocsRelacionados(?array $docsRelacionados): self
    {
        $this->docsRelacionados = $docsRelacionados;

        return $this;
    }

    /**
     * @return string
     */
    public function getOrdenCompra(): ?string
    {
        return $this->ordenCompra;
    }

    /**
     * @param string $ordenCompra
     *
     * @return $this
     */
    public function setOrdenCompra(?string $ordenCompra): self
    {
        $this->ordenCompra = $ordenCompra;

        return $this;
    }

    /**
     * @return PaymentTerms|null
     */
    public function getFormaPago(): ?PaymentTerms
    {
        return $this->formaPago;
    }

    /**
     * @param PaymentTerms|null $formaPago
     * @return $this
     */
    public function setFormaPago(?PaymentTerms $formaPago): self
    {
        $this->formaPago = $formaPago;
        return $this;
    }

    /**
     * @return Cuota[]|null
     */
    public function getCuotas(): ?array
    {
        return $this->cuotas;
    }

    /**
     * @param Cuota[]|null $cuotas
     * @return $this
     */
    public function setCuotas(?array $cuotas): self
    {
        $this->cuotas = $cuotas;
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
            $this->getTipoDoc(),
            $this->getSerie(),
            $this->getCorrelativo(),
        ];

        return join('-', $parts);
    }

    /**
     * @return Contrato|null
     */
    public function getContrato(): ?Contrato
    {
        return $this->contrato;
    }

    /**
     * @param Contrato|null $contrato
     *
     * @return self
     */
    public function setContrato(?Contrato $contrato): self
    {
        $this->contrato = $contrato;

        return $this;
    }

    /**
     * @return Client[]|null
     */
    public function getParticipantes(): ?array
    {
        return $this->participantes;
    }

    /**
     * @param Client[]|null $participantes
     *
     * @return self
     */
    public function setParticipantes(?array $participantes): self
    {
        $this->participantes = $participantes;

        return $this;
    }
}
