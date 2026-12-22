<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 26/07/2017
 * Time: 23:52
 */

declare(strict_types=1);

namespace Tests\Greenter\Processor;

use DateInterval;
use DateTime;
use Exception;
use Greenter\Model\Client\Client;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Note;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryPerception;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\ExtService;
use Greenter\Services\SenderInterface;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SummarySender;
use Greenter\Ws\Services\SunatEndpoints;
use PHPUnit\Framework\TestCase;

/**
 * Documentos de factura, notas, resumen y baja.
 */
class FeProcessorBase extends TestCase
{
    use ProcessorTestTrait;

    /**
     * @param string $className
     * @param string $endpoint
     * @return SenderInterface
     */
    private function getSender($className, $endpoint)
    {
        $client = new SoapClient(SunatEndpoints::WSDL_ENDPOINT);
        $client->setCredentials('20123456789MODDATOS', 'moddatos');
        $client->setService($endpoint);
        $summValids = [Summary::class, Summary::class, Voided::class];
        $sender = in_array($className, $summValids) ? new SummarySender(): new BillSender();
        $sender->setClient($client);

        return $sender;
    }

    /**
     * @param DocumentInterface $document
     * @return BaseResult|BillResult|SummaryResult|null
     */
    protected function getFactoryResult(DocumentInterface $document)
    {
        $sender = $this->getSender(get_class($document), SunatEndpoints::FE_BETA);

        return $this->process($document, $sender);
    }

    /**
     * @return ExtService
     */
    protected function getExtService()
    {
        $client = new SoapClient(SunatEndpoints::WSDL_ENDPOINT);
        $client->setCredentials('20123456789MODDATOS', 'moddatos');
        $client->setService(SunatEndpoints::FE_BETA);
        $service = new ExtService();
        $service->setClient($client);

        return $service;
    }

    protected function getInvoice()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        $invoice = new Invoice();
        $invoice
            ->setFechaVencimiento(new DateTime())
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('123')
            ->setTipoOperacion('0101')
            ->setFormaPago(new FormaPagoContado())
            ->setFechaEmision($this->getDate())
            ->setMoneda('PEN')
            ->setCliente($client)
            ->setTotalGravadas(200)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setValorVenta(200)
            ->setPrecioVenta(236)
            ->setTotal(236)
            ->setEmisor($this->getCompany());

        $detail1 = new SaleDetail();
        $detail1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18.00)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(59);

        $detail2 = new SaleDetail();
        $detail2->setCodigo('C02')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18.00)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(59);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON N SOLES');

        $invoice->setItems([$detail1, $detail2])
            ->setLeyendas([$legend]);

        return $invoice;
    }

    protected function getCreditNote()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        $note = new Note();
        $note
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-111'))
            ->setCodMotivo('07')
            ->setMotivo('ANULACION DE LA OPERACION')
            ->setTipoDoc('07')
            ->setSerie('FF01')
            ->setFechaEmision($this->getDate())
            ->setCorrelativo('123')
            ->setMoneda('PEN')
            ->setCliente($client)
            ->setTotalGravadas(200)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setTotal(236)
            ->setEmisor($this->getCompany());

        $detail1 = new SaleDetail();
        $detail1->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(59);

        $detail2 = new SaleDetail();
        $detail2->setCodigo('C02')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 2')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(59);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON N SOLES');

        $note->setItems([$detail1, $detail2])
            ->setLeyendas([$legend]);

        return $note;
    }

    protected function getCreditNoteV21()
    {
        $client = new Client();
        $client->setTipoDoc('6')
            ->setNumDoc('20000000001')
            ->setRazonSocial('EMPRESA 1');

        $note = new Note();
        $note
            ->setDocAfectado((new Document())->setTipo('01')->setNumero('F001-111'))
            ->setCodMotivo('07')
            ->setMotivo('ANULACION DE LA OPERACION')
            ->setTipoDoc('07')
            ->setSerie('FF01')
            ->setFechaEmision($this->getDate())
            ->setCorrelativo('123')
            ->setMoneda('PEN')
            ->setCliente($client)
            ->setTotalGravadas(200)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setTotal(236)
            ->setEmisor($this->getCompany());

        $detail = new SaleDetail();
        $detail->setCodigo('C023')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PROD 1')
            ->setBaseIgv(100)
            ->setPorcentajeIgv(18.00)
            ->setIgv(18)
            ->setAfectacionIgv('10')
            ->setTotalImpuestos(18)
            ->setValorVenta(100)
            ->setValorUnitario(50)
            ->setPrecioUnitario(56);

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON N SOLES');

        $note->setItems([$detail])
            ->setLeyendas([$legend]);

        return $note;
    }

    protected function getDebitNote()
    {
        $debit = $this->getCreditNote();
        $debit->setCodMotivo('01')
            ->setMotivo('XXXX ')
            ->setTipoDoc('08');

        return $debit;
    }

    protected function getDebitNoteV21()
    {
        $debit = $this->getCreditNoteV21();
        $debit->setCodMotivo('01')
            ->setMotivo('XXXX ')
            ->setTipoDoc('08')
            ->setFechaEmision($this->getDate());

        return $debit;
    }

    protected function getSummary()
    {
        $detiail1 = new SummaryDetail();
        $detiail1->setTipoDoc('07')
            ->setNumero('B001-12')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('44556677'))
            ->setOperacion('1')
            ->setDocAfectado((new Document())
                ->setTipo('03')
                ->setNumero('B001-1'))
            ->setTotal(50.6)
            ->setTotalGravadas(20)
            ->setTotalInafectas(12)
            ->setTotalExoneradas(15)
            ->setIgv(3.6)
            ->setPorcentajeIgv(18.0);

        $detiail2 = new SummaryDetail();
        $detiail2->setTipoDoc('03')
            ->setNumero('B001-22')
            ->setCliente((new Client())->setTipoDoc('1')->setNumDoc('55667733'))
            ->setPercepcion((new SummaryPerception())
                ->setRegimen('01')
                ->setTasa(2.00)
                ->setBase(336.12)
                ->setMonto(6.7224)
                ->setTotal(342.89))
            ->setOperacion('1')
            ->setTotal(336.12)
            ->setTotalGravadas(200)
            ->setTotalExoneradas(30)
            ->setTotalInafectas(20)
            ->setOtrosCargos(10)
            ->setIgv(42.12)
            ->setPorcentajeIgv(18.0)
            ->setIsc(34);

        $sum = new Summary();
        $sum->setFechaDocumentos($this->getDate())
            ->setFechaEmision($this->getDate())
            ->setCorrelativo('001')
            ->setEmisor($this->getCompany())
            ->setItems([$detiail1, $detiail2]);

        return $sum;
    }

    protected function getVoided()
    {
        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('02132132')
            ->setMotivo('ERROR DE SISTEMA');

        $detial2 = new VoidedDetail();
        $detial2->setTipoDoc('07')
            ->setSerie('FC01')
            ->setCorrelativo('123')
            ->setMotivo('ERROR DE RUC');

        $voided = new Voided();
        $voided->setCorrelativo('001')
            ->setFechaEmision($this->getDate())
            ->setFechaDocumentos($this->getDate())
            ->setEmisor($this->getCompany())
            ->setItems([$detial1, $detial2]);

        return $voided;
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
            ->setUrbanizacion('NONE')
            ->setDireccion('AV LS');
        $company->setRuc('20000000001')
            ->setRazonSocial('EMPRESA SAC')
            ->setNombreComercial('EMPRESA')
            ->setDomicilio($address);

        return $company;
    }

    private function getDate()
    {
        $date = new DateTime();
        try {
            $date->sub(new DateInterval('P1D'));
        } catch (Exception $e) {
            echo $e->getMessage();
        }

        return $date;
    }
}