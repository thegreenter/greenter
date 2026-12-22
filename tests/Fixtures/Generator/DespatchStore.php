<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 10/03/2019
 * Time: 22:00
 */

declare(strict_types=1);

namespace Tests\Fixtures\Generator;

use Tests\Fixtures\DocumentGeneratorInterface;
use Tests\Fixtures\SharedStore;
use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\Contenedor;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Puerto;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Despatch\Autorizacion;

class DespatchStore implements DocumentGeneratorInterface
{
    /**
     * @var SharedStore
     */
    private $shared;

    public function __construct(SharedStore $shared)
    {
        $this->shared = $shared;
    }

    public function create(): ?DocumentInterface
    {
        $rel = new AdditionalDoc();
        $rel->setTipoDesc('Factura')
            ->setTipo('01')
            ->setNumero('F001-1')
            ->setRucEmisor('20111111110');

        $transp = new Transportist();
        $transp->setTipoDoc('6')
            ->setNumDoc('20000000002')
            ->setRazonSocial('TRANSPORTES S.A.C')
            ->setRegistroMtc('100101');

        $conductor = (new Driver())
        ->setTipo('Principal')
        ->setTipoDoc('01')
        ->setNumDoc('00000011')
        ->setNombres('Juan')
        ->setApellidos('Perez')
        ->setLicencia('AAAAA');

        $vehiculo = (new Vehicle())
            ->setPlaca('AAA-111')
            ->setTarjetaCirculacion('1111')
            ->setAutorizacion((new Autorizacion())->setNumero('2222')->setEntidad('000001'))
            ->setSecundarios([(new Vehicle())
                ->setPlaca('BBB-111')
                ->setTarjetaCirculacion('33333')
                ->setAutorizacion((new Autorizacion())->setNumero('4444')->setEntidad('000001'))]);

        $envio = new Shipment();
        $envio->setModalidad('01')
            ->setCodMotivo('01')
            ->setMotivo('VENTA ÚX')
            ->setFechaTraslado(new \DateTime())
            ->setConductores([$conductor])
            ->setVehiculo($vehiculo)
            ->setPuerto((new Puerto())
                ->setCodigo('01')
                ->setNombre('Puerto 1'))
            ->setAeropuerto((new Puerto())
                ->setCodigo('02')
                ->setNombre('Aeropuerto 1'))
            ->setIndicadores(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L'])
            ->setPesoTotal(12.5)
            ->setUnidadPeso('KGM')
            ->setPesoItems(10.23)
            ->setSustentoPeso('Ninguna')
            ->setBultos(2)
            ->setContenedores([
                (new Contenedor())->setNumero('1')->setPrecinto('0000001'),
                (new Contenedor())->setNumero('2')->setPrecinto('0000002'),
            ])
            ->setLlegada((new Location('150101', 'AV LIMA'))
                ->setCodLocal('00001')
                ->setRuc('20000000001'))
            ->setPartida((new Location('150203', 'AV ITALIA'))
                ->setCodLocal('00002')
                ->setRuc('20000000002'))
            ->setTransportista($transp);

        // only one port is allowed
        if ($envio->getAeropuerto()) {
            $envio->setPuerto(null);
        }

        $despatch = new Despatch();
        $despatch->setTipoDoc('09')
            ->setSerie('T001')
            ->setCorrelativo('123')
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->shared->getCompany())
            ->setDestinatario($this->shared->getClient())
            ->setProveedor((new Client())
                ->setTipoDoc('6')
                ->setNumDoc('20000000003')
                ->setRazonSocial('GREENTER SA'))
            ->setComprador((new Client())
                ->setTipoDoc('6')
                ->setNumDoc('20000000004')
                ->setRazonSocial('EMPRESA SAC'))
            ->setObservacion('NOTA GUIA')
            ->setDocsRelacionados([$rel])
            ->setEnvio($envio);

        $detail = new DespatchDetail();
        $detail->setCantidad(2)
            ->setUnidad('ZZ')
            ->setDescripcion('PROD 1')
            ->setCodigo('PROD1')
            ->setCodSunat('P001');

        $detail2 = new DespatchDetail();
        $detail2->setCantidad(0.123456789111) // xml formateará a 10 decimales
            ->setUnidad('KGM')
            ->setDescripcion('PROD 2')
            ->setCodigo('PROD2')
            ->setCodSunat('P002')
            ->setAtributos([
                (new DetailAttribute())
                ->setCodigo('01')
                ->setNombre('CONCEPTO')
                ->setValor('TEST')
            ]);

        $despatch->setItems([$detail, $detail2]);

        return $despatch;
    }
}