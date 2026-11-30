<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 08/08/2017
 * Time: 00:03.
 */

declare(strict_types=1);

namespace Greenter\Model\Despatch;

use DateTimeInterface;

/**
 * Class Shipment.
 */
class Shipment
{
    /**
     * Motivo del traslado.
     *
     * @var string
     */
    private ?string $codTraslado = null;
    /**
     * Descripción de motivo de traslado.
     *
     * @var string
     */
    private ?string $desTraslado = null;
    /**
     * Sustento de la diferencia del Peso bruto total de la carga respecto al peso de los ítems seleccionados.
     *
     * @var string
     */
    private ?string $sustentoPeso = null;
    /**
     * Indicador de Transbordo Programado.
     *
     * @var bool
     */
    private ?bool $indTransbordo = null;
    /**
     * Indicador de traslado, Retorno, Transbordo, etc.
     * opciones:
     *
     * SUNAT_Envio_IndicadorTransbordoProgramado
     * SUNAT_Envio_IndicadorTrasladoVehiculoM1L
     * SUNAT_Envio_IndicadorRetornoVehiculoEnvaseVacio
     * SUNAT_Envio_IndicadorRetornoVehiculoVacio
     * SUNAT_Envio_IndicadorTrasladoTotalDAMoDS
     * SUNAT_Envio_IndicadorVehiculoConductoresTransp
     *
     * @var string[]
     */
    private ?array $indicadores = null;
    /**
     * Peso bruto total de los ítems seleccionados (en KGM).
     *
     * @var float
     */
    private ?float $pesoItems = null;
    /**
     * @var float
     */
    private ?float $pesoTotal = null;
    /**
     * @var string
     */
    private ?string $undPesoTotal = null;
    /**
     * Numero de Bultos.
     *
     * @var int
     */
    private ?int $numBultos = null;
    /**
     * @var string
     */
    private ?string $modTraslado = null;
    /**
     * Fecha de inicio del traslado.
     *
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fecTraslado = null;
    /**
     * Fecha de entrega de bienes al transportista.
     *
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fecEntregaBienes = null;
    /**
     * Numero de Contenedor (Motivo Importación).
     *
     * @var string
     */
    private ?string $numContenedor = null;
    /**
     * Contenedores: cada uno con su número y su precinto (Contenedor), o, como
     * antes, solo el texto que se escribe como precinto.
     *
     * @var Contenedor[]|string[]
     */
    private ?array $contenedores = null;
    /**
     * Autorización especial del remitente (campo 10).
     *
     * @var Autorizacion|null
     */
    private ?Autorizacion $autorizacion = null;
    /**
     * Codigo del Puerto. (Puerto o Aeropuerto de embarque/desembarque).
     *
     * @var string
     */
    private ?string $codPuerto = null;
    /**
     * @var Puerto
     */
    private ?Puerto $puerto = null;
    /**
     * @var Puerto
     */
    private ?Puerto $aeropuerto = null;
    /**
     * @var Transportist
     */
    private ?Transportist $transportista = null;
    /**
     * Empresa de transporte subcontratada por el transportista (guía de remisión transportista).
     *
     * @var Transportist
     */
    private $subContratado;
    /**
     * Vehiculo Principal.
     *
     * @var Vehicle
     */
    private ?Vehicle $vehiculo = null;
    /**
     * Conductores principales y secundarios.
     *
     * @var Driver[]
     */
    private ?array $choferes = null;
    /**
     * @var Direction
     */
    private ?Direction $llegada = null;
    /**
     * @var Direction
     */
    private ?Direction $partida = null;

    /**
     * @return string
     */
    public function getCodTraslado(): ?string
    {
        return $this->codTraslado;
    }

    /**
     * @param string $codTraslado
     *
     * @return Shipment
     */
    public function setCodTraslado(?string $codTraslado): Shipment
    {
        $this->codTraslado = $codTraslado;

        return $this;
    }

    /**
     * @return string
     */
    public function getDesTraslado(): ?string
    {
        return $this->desTraslado;
    }

    /**
     * @param string $desTraslado
     *
     * @return Shipment
     */
    public function setDesTraslado(?string $desTraslado): Shipment
    {
        $this->desTraslado = $desTraslado;

        return $this;
    }

    /**
     * @return string
     */
    public function getSustentoPeso(): ?string
    {
        return $this->sustentoPeso;
    }

    /**
     * @param string|null $sustentoPeso
     * @return Shipment
     */
    public function setSustentoPeso(?string $sustentoPeso): Shipment
    {
        $this->sustentoPeso = $sustentoPeso;
        return $this;
    }

    /**
     * @return bool
     */
    public function isIndTransbordo(): ?bool
    {
        return $this->indTransbordo;
    }

    /**
     * @deprecated use setIndicadores
     *
     * @param bool $indTransbordo
     *
     * @return Shipment
     */
    public function setIndTransbordo(?bool $indTransbordo): Shipment
    {
        $this->indTransbordo = $indTransbordo;

        return $this;
    }

    /**
     * @return string[]
     */
    public function getIndicadores(): ?array
    {
        return $this->indicadores;
    }

    /**
     * @param string[] $indicadores
     * @return Shipment
     */
    public function setIndicadores(?array $indicadores): Shipment
    {
        $this->indicadores = $indicadores;
        return $this;
    }

    /**
     * @return float
     */
    public function getPesoItems(): ?float
    {
        return $this->pesoItems;
    }

    /**
     * @param float|null $pesoItems
     * @return Shipment
     */
    public function setPesoItems(?float $pesoItems): Shipment
    {
        $this->pesoItems = $pesoItems;
        return $this;
    }

    /**
     * @return float
     */
    public function getPesoTotal(): ?float
    {
        return $this->pesoTotal;
    }

    /**
     * @param float $pesoTotal
     *
     * @return Shipment
     */
    public function setPesoTotal(?float $pesoTotal): Shipment
    {
        $this->pesoTotal = $pesoTotal;

        return $this;
    }

    /**
     * @return string
     */
    public function getUndPesoTotal(): ?string
    {
        return $this->undPesoTotal;
    }

    /**
     * @param string $undPesoTotal
     *
     * @return Shipment
     */
    public function setUndPesoTotal(?string $undPesoTotal): Shipment
    {
        $this->undPesoTotal = $undPesoTotal;

        return $this;
    }

    /**
     * @return int
     */
    public function getNumBultos(): ?int
    {
        return $this->numBultos;
    }

    /**
     * @param int $numBultos
     *
     * @return Shipment
     */
    public function setNumBultos(?int $numBultos): Shipment
    {
        $this->numBultos = $numBultos;

        return $this;
    }

    /**
     * @return string
     */
    public function getModTraslado(): ?string
    {
        return $this->modTraslado;
    }

    /**
     * @param string $modTraslado
     *
     * @return Shipment
     */
    public function setModTraslado(?string $modTraslado): Shipment
    {
        $this->modTraslado = $modTraslado;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFecTraslado(): ?DateTimeInterface
    {
        return $this->fecTraslado;
    }

    /**
     * @param DateTimeInterface|null $fecTraslado
     *
     * @return Shipment
     */
    public function setFecTraslado(?DateTimeInterface $fecTraslado): Shipment
    {
        $this->fecTraslado = $fecTraslado;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFecEntregaBienes(): ?DateTimeInterface
    {
        return $this->fecEntregaBienes;
    }

    /**
     * @param DateTimeInterface|null $fecEntregaBienes
     *
     * @return Shipment
     */
    public function setFecEntregaBienes(?DateTimeInterface $fecEntregaBienes): Shipment
    {
        $this->fecEntregaBienes = $fecEntregaBienes;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumContenedor(): ?string
    {
        return $this->numContenedor;
    }

    /**
     * @deprecated use setContenedores
     *
     * @param string $numContenedor
     *
     * @return Shipment
     */
    public function setNumContenedor(?string $numContenedor): Shipment
    {
        $this->numContenedor = $numContenedor;

        return $this;
    }

    /**
     * @return Contenedor[]|string[]
     */
    public function getContenedores(): ?array
    {
        return $this->contenedores;
    }

    /**
     * @param Contenedor[]|string[] $contenedores
     * @return Shipment
     */
    public function setContenedores(?array $contenedores): Shipment
    {
        $this->contenedores = $contenedores;
        return $this;
    }

    /**
     * @return string
     */
    public function getCodPuerto(): ?string
    {
        return $this->codPuerto;
    }

    /**
     * @deprecated use setPuerto
     *
     * @param string $codPuerto
     *
     * @return Shipment
     */
    public function setCodPuerto(?string $codPuerto): Shipment
    {
        $this->codPuerto = $codPuerto;

        return $this;
    }

    /**
     * @return Puerto
     */
    public function getPuerto(): ?Puerto
    {
        return $this->puerto;
    }

    /**
     * @param Puerto|null $puerto
     * @return Shipment
     */
    public function setPuerto(?Puerto $puerto): Shipment
    {
        $this->puerto = $puerto;
        return $this;
    }

    /**
     * @return Puerto
     */
    public function getAeropuerto(): ?Puerto
    {
        return $this->aeropuerto;
    }

    /**
     * @param Puerto|null $aeropuerto
     * @return Shipment
     */
    public function setAeropuerto(?Puerto $aeropuerto): Shipment
    {
        $this->aeropuerto = $aeropuerto;
        return $this;
    }

    /**
     * @return Transportist
     */
    public function getTransportista(): ?Transportist
    {
        return $this->transportista;
    }

    /**
     * @param Transportist $transportista
     *
     * @return Shipment
     */
    public function setTransportista(?Transportist $transportista): Shipment
    {
        $this->transportista = $transportista;

        return $this;
    }

    /**
     * @return Transportist
     */
    public function getSubContratado(): ?Transportist
    {
        return $this->subContratado;
    }

    /**
     * @param Transportist|null $subContratado
     *
     * @return Shipment
     */
    public function setSubContratado(?Transportist $subContratado): Shipment
    {
        $this->subContratado = $subContratado;

        return $this;
    }

    /**
     * @return Vehicle
     */
    public function getVehiculo(): ?Vehicle
    {
        return $this->vehiculo;
    }

    /**
     * @param Vehicle|null $vehiculo
     * @return Shipment
     */
    public function setVehiculo(?Vehicle $vehiculo): Shipment
    {
        $this->vehiculo = $vehiculo;
        return $this;
    }

    /**
     * @return Driver[]
     */
    public function getChoferes(): ?array
    {
        return $this->choferes;
    }

    /**
     * @param Driver[] $choferes
     * @return Shipment
     */
    public function setChoferes(?array $choferes): Shipment
    {
        $this->choferes = $choferes;
        return $this;
    }

    /**
     * @return Direction
     */
    public function getLlegada(): ?Direction
    {
        return $this->llegada;
    }

    /**
     * @param Direction $llegada
     *
     * @return Shipment
     */
    public function setLlegada(?Direction $llegada): Shipment
    {
        $this->llegada = $llegada;

        return $this;
    }

    /**
     * @return Direction
     */
    public function getPartida(): ?Direction
    {
        return $this->partida;
    }

    /**
     * @param Direction $partida
     *
     * @return Shipment
     */
    public function setPartida(?Direction $partida): Shipment
    {
        $this->partida = $partida;

        return $this;
    }

    /**
     * @return Autorizacion|null
     */
    public function getAutorizacion(): ?Autorizacion
    {
        return $this->autorizacion;
    }

    /**
     * @param Autorizacion|null $autorizacion
     *
     * @return Shipment
     */
    public function setAutorizacion(?Autorizacion $autorizacion): Shipment
    {
        $this->autorizacion = $autorizacion;

        return $this;
    }
}
