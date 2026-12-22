<?php
/**
 * Created by PhpStorm.
 * User: Admi
 * nistrador
 * Date: 04/10/2017
 * Time: 12:10 PM.
 */

declare(strict_types=1);

namespace Greenter\Model\Summary;

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Document;

/**
 * Class SummaryDetail.
 */
class SummaryDetail
{
    /**
     * @var string
     */
    private ?string $tipoDoc = null;

    /**
     * @var string
     */
    private ?string $numero = null;

    /**
     * Adquirente o usuario: tipo y número de documento, y apellidos y nombres o razón social.
     *
     * @var Client|null
     */
    private ?Client $cliente = null;

    /**
     * Boleta de Venta que se modifica.
     *
     * @var Document
     */
    private ?Document $docAfectado = null;

    /**
     * @var SummaryPerception
     */
    private ?SummaryPerception $percepcion = null;

    /**
     * Operaciones gratuitas desagregadas (catálogo 11: 06-09) e IGV de gratuitas (9996).
     *
     * @var SummaryGratuitas|null
     */
    private ?SummaryGratuitas $gratuitas = null;

    /**
     * Estado del item (catalog: 19).
     *
     * @var string
     */
    private ?string $operacion = null;

    /**
     * @var float
     */
    private ?float $total = null;

    /**
     * @var ?float
     */
    private ?float $porcentajeIgv = null;

    /**
     * @var float
     */
    private ?float $totalGravadas = null;

    /**
     * @var float
     */
    private ?float $totalInafectas = null;

    /**
     * @var float
     */
    private ?float $totalExoneradas = null;

    /**
     * @var float
     */
    private ?float $totalExportacion = null;

    /**
     * Operaciones gratuitas consolidadas (catálogo 11: 05).
     *
     * @deprecated El código 05 "Gratuitas" del catálogo 11 deja de ser válido a partir del
     *             2027-01-01 (hoja «Control de Cambios» de las reglas de validación SUNAT
     *             26.08.2026). Usar setGratuitas() con SummaryGratuitas (códigos 06, 07, 08 y 09).
     *
     * @var float
     */
    private ?float $totalGratuitas = null;

    /**
     * Otros Cargos.
     *
     * @var float
     */
    private ?float $otrosCargos = null;

    /**
     * @var float
     */
    private ?float $igv = null;

    /**
     * @var float
     */
    private ?float $ivap = null;

    /**
     * @var float
     */
    private ?float $isc = null;

    /**
     * @var float
     */
    private ?float $otrosTributos = null;

    /**
     * @var float
     */
    private ?float $icbper = null;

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
     * @return SummaryDetail
     */
    public function setTipoDoc(?string $tipoDoc): SummaryDetail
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
     * @return SummaryDetail
     */
    public function setNumero(?string $numero): SummaryDetail
    {
        $this->numero = $numero;

        return $this;
    }

    /**
     * @return Client|null
     */
    public function getCliente(): ?Client
    {
        return $this->cliente;
    }

    /**
     * @param Client|null $cliente
     *
     * @return SummaryDetail
     */
    public function setCliente(?Client $cliente): SummaryDetail
    {
        $this->cliente = $cliente;

        return $this;
    }

    /**
     * @return Document
     */
    public function getDocAfectado(): ?Document
    {
        return $this->docAfectado;
    }

    /**
     * @param Document $docAfectado
     *
     * @return SummaryDetail
     */
    public function setDocAfectado(?Document $docAfectado): SummaryDetail
    {
        $this->docAfectado = $docAfectado;

        return $this;
    }

    /**
     * @return SummaryPerception
     */
    public function getPercepcion(): ?SummaryPerception
    {
        return $this->percepcion;
    }

    /**
     * @param SummaryPerception $percepcion
     *
     * @return SummaryDetail
     */
    public function setPercepcion(?SummaryPerception $percepcion): SummaryDetail
    {
        $this->percepcion = $percepcion;

        return $this;
    }

    /**
     * @return SummaryGratuitas|null
     */
    public function getGratuitas(): ?SummaryGratuitas
    {
        return $this->gratuitas;
    }

    /**
     * @param SummaryGratuitas|null $gratuitas
     *
     * @return SummaryDetail
     */
    public function setGratuitas(?SummaryGratuitas $gratuitas): SummaryDetail
    {
        $this->gratuitas = $gratuitas;

        return $this;
    }

    /**
     * @return string
     */
    public function getOperacion(): ?string
    {
        return $this->operacion;
    }

    /**
     * @param string $operacion
     *
     * @return SummaryDetail
     */
    public function setOperacion(?string $operacion): SummaryDetail
    {
        $this->operacion = $operacion;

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
     * @return SummaryDetail
     */
    public function setTotal(?float $total): SummaryDetail
    {
        $this->total = $total;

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
     * @return SummaryDetail
     */
    public function setPorcentajeIgv(?float $porcentajeIgv): SummaryDetail
    {
        $this->porcentajeIgv = $porcentajeIgv;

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
     * @return SummaryDetail
     */
    public function setTotalGravadas(?float $totalGravadas): SummaryDetail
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
     * @return SummaryDetail
     */
    public function setTotalInafectas(?float $totalInafectas): SummaryDetail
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
     * @return SummaryDetail
     */
    public function setTotalExoneradas(?float $totalExoneradas): SummaryDetail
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
     * @return SummaryDetail
     */
    public function setTotalExportacion(?float $totalExportacion): SummaryDetail
    {
        $this->totalExportacion = $totalExportacion;

        return $this;
    }

    /**
     * Operaciones gratuitas consolidadas (catálogo 11: 05).
     *
     * @deprecated El código 05 "Gratuitas" del catálogo 11 deja de ser válido a partir del
     *             2027-01-01 (hoja «Control de Cambios» de las reglas de validación SUNAT
     *             26.08.2026). Usar setGratuitas() con SummaryGratuitas (códigos 06, 07, 08 y 09).
     *
     * @return float
     */
    public function getTotalGratuitas(): ?float
    {
        return $this->totalGratuitas;
    }

    /**
     * Operaciones gratuitas consolidadas (catálogo 11: 05).
     *
     * @deprecated El código 05 "Gratuitas" del catálogo 11 deja de ser válido a partir del
     *             2027-01-01 (hoja «Control de Cambios» de las reglas de validación SUNAT
     *             26.08.2026). Usar setGratuitas() con SummaryGratuitas (códigos 06, 07, 08 y 09).
     *
     * @param float $totalGratuitas
     *
     * @return SummaryDetail
     */
    public function setTotalGratuitas(?float $totalGratuitas): SummaryDetail
    {
        $this->totalGratuitas = $totalGratuitas;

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
     * @return SummaryDetail
     */
    public function setOtrosCargos(?float $otrosCargos): SummaryDetail
    {
        $this->otrosCargos = $otrosCargos;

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
     * @return SummaryDetail
     */
    public function setIgv(?float $igv): SummaryDetail
    {
        $this->igv = $igv;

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
     * @return SummaryDetail
     */
    public function setIvap(?float $ivap): SummaryDetail
    {
        $this->ivap = $ivap;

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
     * @return SummaryDetail
     */
    public function setIsc(?float $isc): SummaryDetail
    {
        $this->isc = $isc;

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
     * @return SummaryDetail
     */
    public function setOtrosTributos(?float $otrosTributos): SummaryDetail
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
     * @return SummaryDetail
     */
    public function setIcbper(?float $icbper): SummaryDetail
    {
        $this->icbper = $icbper;

        return $this;
    }
}
