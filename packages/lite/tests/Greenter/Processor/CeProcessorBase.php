<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 09/08/2017
 * Time: 20:15
 */

declare(strict_types=1);

namespace Tests\Greenter\Processor;

use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\ExtService;
use Greenter\Services\SenderInterface;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SummarySender;
use Greenter\Ws\Services\SunatEndpoints;
use PHPUnit\Framework\TestCase;

/**
 * Documentos de retención, percepción, reversión y guía.
 */
class CeProcessorBase extends TestCase
{
    use ProcessorTestTrait;

    /**
     * @param DocumentInterface $document
     * @return BaseResult|\Greenter\Model\Response\BillResult|\Greenter\Model\Response\SummaryResult
     */
    protected function getFactoryResult(DocumentInterface $document)
    {
        $url = SunatEndpoints::RETENCION_BETA;

        $sender = $this->getSender(get_class($document), $url);

        return $this->process($document, $sender, ['cache' => false]);
    }

    /**
     * @param string $className
     * @param string $endpoint
     * @return SenderInterface
     */
    private function getSender($className, $endpoint)
    {
        $summValids = [Summary::class, Reversion::class];
        $client = new SoapClient();
        $client->setCredentials('20123456789MODDATOS', 'moddatos');
        $client->setService($endpoint);
        $sender = in_array($className, $summValids) ? new SummarySender(): new BillSender();
        $sender->setClient($client);

        return $sender;
    }

    /**
     * @return ExtService
     */
    protected function getExtService()
    {
        $client = new SoapClient(SunatEndpoints::WSDL_ENDPOINT);
        $client->setCredentials('20123456789MODDATOS', 'moddatos');
        $client->setService(SunatEndpoints::RETENCION_BETA);
        $service = new ExtService();
        $service->setClient($client);

        return $service;
    }

    /**
     * @param DocumentInterface $document
     * @return string
     */
    protected function getXmlSigned(DocumentInterface $document)
    {
        return $this->createProcessor($this->createMock(SenderInterface::class))->getXmlSigned($document);
    }

    /**
     * @return Retention
     */
    protected function getRetention()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        list($pay, $cambio) = $this->getExtras();
        $retention = new Retention();
        $retention
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->getCompany())
            ->setProveedor($client)
            ->setObservacion('NOTA /><!-- HI -->')
            ->setTotalRetenido(10)
            ->setTotalPagado(200)
            ->setRegimen('01')
            ->setTasa(3);

        $detail = new RetentionDetail();
        $detail->setTipoDoc('01')
            ->setNumDoc('F001-1')
            ->setFechaEmision(new \DateTime())
            ->setFechaRetencion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(210)
            ->setNetoPagar(200)
            ->setRetenido(10)
            ->setPago($pay)
            ->setTipoCambio($cambio);

        $retention->setItems([$detail]);

        return $retention;
    }

    /**
     * @return Perception
     */
    protected function getPerception()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        list($pay, $cambio) = $this->getExtras();
        $perception = new Perception();
        $perception
            ->setSerie('P001')
            ->setCorrelativo('123')
            ->setFechaEmision($this->getDate())
            ->setObservacion('NOTA PRUEBA />')
            ->setEmisor($this->getCompany())
            ->setCliente($client)
            ->setTotalPercibido(10)
            ->setTotalCobrado(210)
            ->setRegimen('01')
            ->setTasa(2);

        $detail = new PerceptionDetail();
        $detail->setTipoDoc('01')
            ->setNumDoc('F001-1')
            ->setFechaEmision(new \DateTime())
            ->setFechaPercepcion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(200)
            ->setNetoCobrar(210)
            ->setPercibido(10)
            ->setCobro($pay)
            ->setTipoCambio($cambio);

        $perception->setItems([$detail]);

        return $perception;
    }

    /**
     * @return array
     */
    private function getExtras()
    {
        $pay = new Payment();
        $pay->setMoneda('PEN')
            ->setFecha(new \DateTime())
            ->setMonto(100);

        $cambio = new ExchangeRate();
        $cambio->setFecha(new \DateTime())
            ->setFactor(1)
            ->setMonedaDestino('PEN')
            ->setMonedaOrigen('PEN');

        return [$pay, $cambio];
    }

    /**
     * @return Reversion
     * @throws \Exception
     */
    protected function getReversion()
    {
        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('02132132')
            ->setMotivo('ERROR DE SISTEMA');

        $detial2 = new VoidedDetail();
        $detial2->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setMotivo('ERROR DE RUC');

        $fechaDocumentos = clone $this->getDate();
        $fechaDocumentos->sub(new \DateInterval('P2D'));
        $reversion = new Reversion();
        $reversion->setCorrelativo('001')
            ->setFechaEmision($this->getDate())
            ->setFechaDocumentos($fechaDocumentos)
            ->setEmisor($this->getCompany())
            ->setItems([$detial1, $detial2]);

        return $reversion;
    }

    /**
     * @return Company
     */
    private function getCompany()
    {
        $company = new Company();
        $address = new Address();
        $address->setUbigeo('150101')
            ->setDepartamento('LIMA')
            ->setProvincia('LIMA')
            ->setDistrito('LIMA')
            ->setDireccion('AV LS');
        $company->setRuc('20000000001')
            ->setRazonSocial('EMPRESA SAC')
            ->setNombreComercial('EMPRESA')
            ->setDomicilio($address);

        return $company;
    }

    private function getDate()
    {
        $date = new \DateTime();
        $date->sub(new \DateInterval('P1D'));

        return $date;
    }
}