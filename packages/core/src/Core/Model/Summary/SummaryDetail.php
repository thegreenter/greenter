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
    private ?string $serieNro = null;

    /**
     * @var string
     */
    private ?string $clienteTipo = null;

    /**
     * @var string
     */
    private ?string $clienteNro = null;

    /**
     * Apellidos y nombres, denominación o razón social del adquiriente o usuario.
     *
     * @var string|null
     */
    private ?string $clienteNombre = null;

    /**
     * Boleta de Venta que se modifica.
     *
     * @var Document
     */
    private ?Document $docReferencia = null;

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
    private ?string $estado = null;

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
    private ?float $mtoOperGravadas = null;

    /**
     * @var float
     */
    private ?float $mtoOperInafectas = null;

    /**
     * @var float
     */
    private ?float $mtoOperExoneradas = null;

    /**
     * @var float
     */
    private ?float $mtoOperExportacion = null;

    /**
     * Operaciones gratuitas consolidadas (catálogo 11: 05).
     *
     * @deprecated El código 05 "Gratuitas" del catálogo 11 deja de ser válido a partir del
     *             2027-01-01 (hoja «Control de Cambios» de las reglas de validación SUNAT
     *             26.08.2026). Usar setGratuitas() con SummaryGratuitas (códigos 06, 07, 08 y 09).
     *
     * @var float
     */
    private ?float $mtoOperGratuitas = null;

    /**
     * Otros Cargos.
     *
     * @var float
     */
    private ?float $mtoOtrosCargos = null;

    /**
     * @var float
     */
    private ?float $mtoIGV = null;

    /**
     * @var float
     */
    private ?float $mtoIvap = null;

    /**
     * @var float
     */
    private ?float $mtoISC = null;

    /**
     * @var float
     */
    private ?float $mtoOtrosTributos = null;

    /**
     * @var float
     */
    private ?float $mtoIcbper = null;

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
    public function getSerieNro(): ?string
    {
        return $this->serieNro;
    }

    /**
     * @param string $serieNro
     *
     * @return SummaryDetail
     */
    public function setSerieNro(?string $serieNro): SummaryDetail
    {
        $this->serieNro = $serieNro;

        return $this;
    }

    /**
     * @return string
     */
    public function getClienteTipo(): ?string
    {
        return $this->clienteTipo;
    }

    /**
     * @param string $clienteTipo
     *
     * @return SummaryDetail
     */
    public function setClienteTipo(?string $clienteTipo): SummaryDetail
    {
        $this->clienteTipo = $clienteTipo;

        return $this;
    }

    /**
     * @return string
     */
    public function getClienteNro(): ?string
    {
        return $this->clienteNro;
    }

    /**
     * @param string $clienteNro
     *
     * @return SummaryDetail
     */
    public function setClienteNro(?string $clienteNro): SummaryDetail
    {
        $this->clienteNro = $clienteNro;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getClienteNombre(): ?string
    {
        return $this->clienteNombre;
    }

    /**
     * @param string|null $clienteNombre
     *
     * @return SummaryDetail
     */
    public function setClienteNombre(?string $clienteNombre): SummaryDetail
    {
        $this->clienteNombre = $clienteNombre;

        return $this;
    }

    /**
     * @return Document
     */
    public function getDocReferencia(): ?Document
    {
        return $this->docReferencia;
    }

    /**
     * @param Document $docReferencia
     *
     * @return SummaryDetail
     */
    public function setDocReferencia(?Document $docReferencia): SummaryDetail
    {
        $this->docReferencia = $docReferencia;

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
    public function getEstado(): ?string
    {
        return $this->estado;
    }

    /**
     * @param string $estado
     *
     * @return SummaryDetail
     */
    public function setEstado(?string $estado): SummaryDetail
    {
        $this->estado = $estado;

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
    public function getMtoOperGravadas(): ?float
    {
        return $this->mtoOperGravadas;
    }

    /**
     * @param float $mtoOperGravadas
     *
     * @return SummaryDetail
     */
    public function setMtoOperGravadas(?float $mtoOperGravadas): SummaryDetail
    {
        $this->mtoOperGravadas = $mtoOperGravadas;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoOperInafectas(): ?float
    {
        return $this->mtoOperInafectas;
    }

    /**
     * @param float $mtoOperInafectas
     *
     * @return SummaryDetail
     */
    public function setMtoOperInafectas(?float $mtoOperInafectas): SummaryDetail
    {
        $this->mtoOperInafectas = $mtoOperInafectas;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoOperExoneradas(): ?float
    {
        return $this->mtoOperExoneradas;
    }

    /**
     * @param float $mtoOperExoneradas
     *
     * @return SummaryDetail
     */
    public function setMtoOperExoneradas(?float $mtoOperExoneradas): SummaryDetail
    {
        $this->mtoOperExoneradas = $mtoOperExoneradas;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoOperExportacion(): ?float
    {
        return $this->mtoOperExportacion;
    }

    /**
     * @param float $mtoOperExportacion
     *
     * @return SummaryDetail
     */
    public function setMtoOperExportacion(?float $mtoOperExportacion): SummaryDetail
    {
        $this->mtoOperExportacion = $mtoOperExportacion;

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
    public function getMtoOperGratuitas(): ?float
    {
        return $this->mtoOperGratuitas;
    }

    /**
     * Operaciones gratuitas consolidadas (catálogo 11: 05).
     *
     * @deprecated El código 05 "Gratuitas" del catálogo 11 deja de ser válido a partir del
     *             2027-01-01 (hoja «Control de Cambios» de las reglas de validación SUNAT
     *             26.08.2026). Usar setGratuitas() con SummaryGratuitas (códigos 06, 07, 08 y 09).
     *
     * @param float $mtoOperGratuitas
     *
     * @return SummaryDetail
     */
    public function setMtoOperGratuitas(?float $mtoOperGratuitas): SummaryDetail
    {
        $this->mtoOperGratuitas = $mtoOperGratuitas;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoOtrosCargos(): ?float
    {
        return $this->mtoOtrosCargos;
    }

    /**
     * @param float $mtoOtrosCargos
     *
     * @return SummaryDetail
     */
    public function setMtoOtrosCargos(?float $mtoOtrosCargos): SummaryDetail
    {
        $this->mtoOtrosCargos = $mtoOtrosCargos;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoIGV(): ?float
    {
        return $this->mtoIGV;
    }

    /**
     * @param float $mtoIGV
     *
     * @return SummaryDetail
     */
    public function setMtoIGV(?float $mtoIGV): SummaryDetail
    {
        $this->mtoIGV = $mtoIGV;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoIvap(): ?float
    {
        return $this->mtoIvap;
    }

    /**
     * @param float $mtoIvap
     *
     * @return SummaryDetail
     */
    public function setMtoIvap(?float $mtoIvap): SummaryDetail
    {
        $this->mtoIvap = $mtoIvap;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoISC(): ?float
    {
        return $this->mtoISC;
    }

    /**
     * @param float $mtoISC
     *
     * @return SummaryDetail
     */
    public function setMtoISC(?float $mtoISC): SummaryDetail
    {
        $this->mtoISC = $mtoISC;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoOtrosTributos(): ?float
    {
        return $this->mtoOtrosTributos;
    }

    /**
     * @param float $mtoOtrosTributos
     *
     * @return SummaryDetail
     */
    public function setMtoOtrosTributos(?float $mtoOtrosTributos): SummaryDetail
    {
        $this->mtoOtrosTributos = $mtoOtrosTributos;

        return $this;
    }

    /**
     * @return float
     */
    public function getMtoIcbper(): ?float
    {
        return $this->mtoIcbper;
    }

    /**
     * @param float $mtoIcbper
     *
     * @return SummaryDetail
     */
    public function setMtoIcbper(?float $mtoIcbper): SummaryDetail
    {
        $this->mtoIcbper = $mtoIcbper;

        return $this;
    }
}
