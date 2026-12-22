<?php

declare(strict_types=1);

namespace Greenter\Model\Summary;

/**
 * Operaciones gratuitas de una línea del resumen diario.
 *
 * Desagregado según las reglas de validación SUNAT (26.08.2026), reemplaza al
 * código 05 "Gratuitas" del catálogo 11, desactivado a partir del 2027-01-01.
 */
class SummaryGratuitas
{
    /**
     * Operaciones gratuitas gravadas (catálogo 11: 06).
     *
     * @var float|null
     */
    private ?float $gravadas = null;

    /**
     * Operaciones gratuitas exoneradas (catálogo 11: 07).
     *
     * @var float|null
     */
    private ?float $exoneradas = null;

    /**
     * Operaciones gratuitas inafectas (catálogo 11: 08).
     *
     * @var float|null
     */
    private ?float $inafectas = null;

    /**
     * Operaciones gratuitas de exportación (catálogo 11: 09).
     *
     * @var float|null
     */
    private ?float $exportacion = null;

    /**
     * IGV de las operaciones gratuitas (tributo 9996 - GRA).
     *
     * La tasa del tributo se toma de SummaryDetail::porcentajeIgv (regla 2992).
     *
     * @var float|null
     */
    private ?float $igv = null;

    /**
     * @return float|null
     */
    public function getGravadas(): ?float
    {
        return $this->gravadas;
    }

    /**
     * @param float|null $gravadas
     *
     * @return SummaryGratuitas
     */
    public function setGravadas(?float $gravadas): SummaryGratuitas
    {
        $this->gravadas = $gravadas;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getExoneradas(): ?float
    {
        return $this->exoneradas;
    }

    /**
     * @param float|null $exoneradas
     *
     * @return SummaryGratuitas
     */
    public function setExoneradas(?float $exoneradas): SummaryGratuitas
    {
        $this->exoneradas = $exoneradas;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getInafectas(): ?float
    {
        return $this->inafectas;
    }

    /**
     * @param float|null $inafectas
     *
     * @return SummaryGratuitas
     */
    public function setInafectas(?float $inafectas): SummaryGratuitas
    {
        $this->inafectas = $inafectas;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getExportacion(): ?float
    {
        return $this->exportacion;
    }

    /**
     * @param float|null $exportacion
     *
     * @return SummaryGratuitas
     */
    public function setExportacion(?float $exportacion): SummaryGratuitas
    {
        $this->exportacion = $exportacion;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getIgv(): ?float
    {
        return $this->igv;
    }

    /**
     * @param float|null $igv
     *
     * @return SummaryGratuitas
     */
    public function setIgv(?float $igv): SummaryGratuitas
    {
        $this->igv = $igv;

        return $this;
    }
}
