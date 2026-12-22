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
use InvalidArgumentException;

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
    private ?string $codMotivo = null;
    /**
     * Descripción de motivo de traslado.
     *
     * @var string
     */
    private ?string $motivo = null;
    /**
     * Sustento de la diferencia del Peso bruto total de la carga respecto al peso de los ítems seleccionados.
     *
     * @var string
     */
    private ?string $sustentoPeso = null;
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
    private ?string $unidadPeso = null;
    /**
     * Numero de Bultos.
     *
     * @var int
     */
    private ?int $bultos = null;
    /**
     * @var string
     */
    private ?string $modalidad = null;
    /**
     * Fecha de inicio del traslado.
     *
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fechaTraslado = null;
    /**
     * Fecha de entrega de bienes al transportista.
     *
     * @var DateTimeInterface|null
     */
    private ?DateTimeInterface $fechaEntrega = null;
    /**
     * Contenedores: cada uno con su número y su precinto.
     *
     * @var Contenedor[]|null
     */
    private ?array $contenedores = null;
    /**
     * Autorización especial del remitente (campo 10).
     *
     * @var Autorizacion|null
     */
    private ?Autorizacion $autorizacionRemitente = null;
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
    private ?array $conductores = null;
    /**
     * @var Location
     */
    private ?Location $llegada = null;
    /**
     * @var Location
     */
    private ?Location $partida = null;

    /**
     * @return string
     */
    public function getCodMotivo(): ?string
    {
        return $this->codMotivo;
    }

    /**
     * @param string $codMotivo
     *
     * @return Shipment
     */
    public function setCodMotivo(?string $codMotivo): Shipment
    {
        $this->codMotivo = $codMotivo;

        return $this;
    }

    /**
     * @return string
     */
    public function getMotivo(): ?string
    {
        return $this->motivo;
    }

    /**
     * @param string $motivo
     *
     * @return Shipment
     */
    public function setMotivo(?string $motivo): Shipment
    {
        $this->motivo = $motivo;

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
    public function getUnidadPeso(): ?string
    {
        return $this->unidadPeso;
    }

    /**
     * @param string $unidadPeso
     *
     * @return Shipment
     */
    public function setUnidadPeso(?string $unidadPeso): Shipment
    {
        $this->unidadPeso = $unidadPeso;

        return $this;
    }

    /**
     * @return int
     */
    public function getBultos(): ?int
    {
        return $this->bultos;
    }

    /**
     * @param int $bultos
     *
     * @return Shipment
     */
    public function setBultos(?int $bultos): Shipment
    {
        $this->bultos = $bultos;

        return $this;
    }

    /**
     * @return string
     */
    public function getModalidad(): ?string
    {
        return $this->modalidad;
    }

    /**
     * @param string $modalidad
     *
     * @return Shipment
     */
    public function setModalidad(?string $modalidad): Shipment
    {
        $this->modalidad = $modalidad;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaTraslado(): ?DateTimeInterface
    {
        return $this->fechaTraslado;
    }

    /**
     * @param DateTimeInterface|null $fechaTraslado
     *
     * @return Shipment
     */
    public function setFechaTraslado(?DateTimeInterface $fechaTraslado): Shipment
    {
        $this->fechaTraslado = $fechaTraslado;

        return $this;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaEntrega(): ?DateTimeInterface
    {
        return $this->fechaEntrega;
    }

    /**
     * @param DateTimeInterface|null $fechaEntrega
     *
     * @return Shipment
     */
    public function setFechaEntrega(?DateTimeInterface $fechaEntrega): Shipment
    {
        $this->fechaEntrega = $fechaEntrega;

        return $this;
    }

    /**
     * @return Contenedor[]|null
     */
    public function getContenedores(): ?array
    {
        return $this->contenedores;
    }

    /**
     * @param Contenedor[]|null $contenedores
     * @return Shipment
     * @throws InvalidArgumentException Si algún elemento no es un Contenedor
     */
    public function setContenedores(?array $contenedores): Shipment
    {
        foreach ($contenedores ?? [] as $contenedor) {
            if (!$contenedor instanceof Contenedor) {
                throw new InvalidArgumentException('Cada contenedor debe ser una instancia de '.Contenedor::class);
            }
        }

        $this->contenedores = $contenedores;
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
    public function getConductores(): ?array
    {
        return $this->conductores;
    }

    /**
     * @param Driver[] $conductores
     * @return Shipment
     */
    public function setConductores(?array $conductores): Shipment
    {
        $this->conductores = $conductores;
        return $this;
    }

    /**
     * @return Location
     */
    public function getLlegada(): ?Location
    {
        return $this->llegada;
    }

    /**
     * @param Location $llegada
     *
     * @return Shipment
     */
    public function setLlegada(?Location $llegada): Shipment
    {
        $this->llegada = $llegada;

        return $this;
    }

    /**
     * @return Location
     */
    public function getPartida(): ?Location
    {
        return $this->partida;
    }

    /**
     * @param Location $partida
     *
     * @return Shipment
     */
    public function setPartida(?Location $partida): Shipment
    {
        $this->partida = $partida;

        return $this;
    }

    /**
     * @return Autorizacion|null
     */
    public function getAutorizacionRemitente(): ?Autorizacion
    {
        return $this->autorizacionRemitente;
    }

    /**
     * @param Autorizacion|null $autorizacionRemitente
     *
     * @return Shipment
     */
    public function setAutorizacionRemitente(?Autorizacion $autorizacionRemitente): Shipment
    {
        $this->autorizacionRemitente = $autorizacionRemitente;

        return $this;
    }
}
