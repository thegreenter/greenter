<?php

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Prepayment;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\SalePerception;
use Greenter\Validator\SymfonyValidator;
use PHPUnit\Framework\TestCase;
use Tests\Greenter\Validator\Listener\InvoiceListener;

class FeInvoiceValidatorTest extends TestCase
{
    use ValidatorTrait;

    /**
     * @dataProvider dataDocs
     * @param Invoice $invoice
     */
    public function testValidateInvoice(Invoice $invoice)
    {
        $validator = $this->getValidator();

        $errors = $validator->validate($invoice);

        $this->assertEquals(0, $errors->count());
    }

    public function testValidatorInstance()
    {
        /**@var $validator SymfonyValidator */
        $validator = $this->getValidator();

        $this->assertNotNull($validator->getValidator());
    }

    public function testNotValidDateWithListener()
    {
        $invoice = $this->getInvoice();
        $invoice->setFechaEmision(new DateTime('-8 days'));
        /**@var $validator SymfonyValidator */
        $validator = $this->getValidator();
        $validator->getMetadatFactory()->setListener(new InvoiceListener());
        $errors = $validator->validate($invoice);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('fechaEmision', $errors->get(0)->getPropertyPath());
    }

    public function testValidateNotValidInvoice()
    {
        $invoice = $this->getInvoice();
        $invoice->setTotalImpuestos(null);
        $invoice->getPercepcion()->setTasa(null);
        $invoice->setTipoOperacion('');
        $invoice->setValorVenta(null);
        $invoice->setFormaPago(null);

        $validator = $this->getValidator();
        $errors = $validator->validate($invoice);

        $this->assertEquals(5, $errors->count());
    }

    private function getInvoice()
    {
        $invoice = new Invoice();
        $invoice
            ->setTipoOperacion('0101')
            ->setOtrosDescuentos(23)
            ->setFechaVencimiento(new DateTime())
            ->setPercepcion(
                (new SalePerception())
                ->setRegimen('01')
                ->setTasa(3)
                ->setMonto(2)
                ->setBase(3)
                ->setTotal(4)
            )->setOrdenCompra('001-12112')
            ->setDetraccion(
                (new Detraction())
                ->setMonto(2228.3)
                ->setPorcentaje(9)
                ->setCodBien('00')
                ->setMedioPago('01')
                ->setCuenta('2222-2222')
            )->setAnticipos([(new Prepayment())
                ->setTotal(100)
                ->setTipoDoc('02')
                ->setNumDoc('F001-21')
            ])->setTotalAnticipos(300)
            ->setDocsRelacionados([(new Document())
                ->setTipo('01')
                ->setNumero('F001-123')
            ])
            ->setGuias([(new Document())
                ->setTipo('09')
                ->setNumero('T001-1')
            ])
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('123')
            ->setFechaEmision(new DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setMoneda('PEN')
            ->setCliente(
                (new Client())
                ->setTipoDoc('6')
                ->setNumDoc('20000000001')
                ->setRazonSocial('EMPRESA 1')
            )->setTotalGravadas(200)
            ->setIgv(36)
            ->setBaseIsc(100)
            ->setIsc(2)
            ->setTotalImpuestos(38)
            ->setOtrosCargos(12)
            ->setOtrosTributos(1)
            ->setValorVenta(230)
            ->setTotal(236)
            ->setEmisor($this->getCompany())
            ->setItems([(new SaleDetail())
                ->setCodigo('C023')
                ->setCodSunat('P001')
                ->setUnidad('NIU')
                ->setCantidad(2)
                ->setDescripcion('PROD 2')
                ->setBaseIgv(100)
                ->setPorcentajeIgv(18)
                ->setIgv(18)
                ->setBaseIgv(50)
                ->setPorcentajeIsc(6.00)
                ->setIsc(3)
                ->setSistemaIsc('3')
                ->setValorGratuito(12)
                ->setAfectacionIgv('10')
                ->setTotalImpuestos(21)
                ->setValorVenta(100)
                ->setValorUnitario(50)
                ->setPrecioUnitario(56)
            ])->setLeyendas([
                (new Legend())
                    ->setCodigo('1000')
                    ->setValor('SON N SOLES')
            ]);

        return $invoice;
    }

    private function getInvoicePagoCredito()
    {
        $invoiceBase = $this->getInvoice();

        return $invoiceBase->setFormaPago(new FormaPagoCredito(20));
    }

    public function dataDocs()
    {
        return [
          [$this->getInvoice()],
          [$this->getInvoicePagoCredito()],
        ];
    }
}
