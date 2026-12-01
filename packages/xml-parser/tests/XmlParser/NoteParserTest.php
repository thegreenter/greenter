<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 05/10/2017
 * Time: 11:16 AM
 */

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use Greenter\Model\Sale\Note;
use Greenter\XmlParser\NoteParser;
use PHPUnit\Framework\TestCase;

/**
 * Class NoteParserTest
 * @package Tests\Greenter\Xml\Greenter\Parser
 */
class NoteParserTest extends TestCase
{
    public function testCreditNote()
    {
        $parser = new NoteParser();
        $xml = file_get_contents(__DIR__ . '/../Resources/note/notacr-fac.xml');
        /**@var $obj Note */
        $obj = $parser->parse($xml);

        $this->assertEquals('07', $obj->getTipoDoc());
        $this->assertEquals('F001', $obj->getSerie());
        $this->assertLessThanOrEqual(8, strlen($obj->getCorrelativo()));
        $this->assertNotEmpty($obj->getTipDocAfectado());
        $this->assertNotEmpty($obj->getNumDocfectado());
        $this->assertNotEmpty($obj->getCodMotivo());
        $this->assertGreaterThan(0, count($obj->getDetails()));
        $this->assertGreaterThan(1, count($obj->getGuias()));
    }

    /**
     * La versión UBL del modelo es la del XML (cbc:UBLVersionID), no la versión por defecto (2.1).
     */
    public function testParseUblVersion()
    {
        $parser = new NoteParser();
        $xml = file_get_contents(__DIR__.'/../Resources/note/notacr-fac.xml');

        /**@var $ubl20 Note */
        $ubl20 = $parser->parse($xml);
        $this->assertSame('2.0', $ubl20->getUblVersion());

        /**@var $ubl21 Note */
        $ubl21 = $parser->parse(str_replace('<cbc:UBLVersionID>2.0<', '<cbc:UBLVersionID>2.1<', $xml));
        $this->assertSame('2.1', $ubl21->getUblVersion());
    }

    public function testParseDescuentoDetalle()
    {
        $xml = file_get_contents(__DIR__.'/../Resources/note/notacr-fac.xml');
        $allowance = '<cac:AllowanceCharge><cbc:ChargeIndicator>false</cbc:ChargeIndicator>'
            .'<cbc:Amount currencyID="PEN">5.00</cbc:Amount></cac:AllowanceCharge></cac:CreditNoteLine>';
        $xml = preg_replace('#</cac:CreditNoteLine>#', $allowance, $xml, 1);

        /**@var $note Note */
        $note = (new NoteParser())->parse($xml);

        $this->assertSame(5.0, $note->getDetails()[0]->getDescuento());
    }

    /**
     * Percepción (2001), tributo OTROS y valor referencial gratuito (02) de UBL 2.0.
     */
    public function testParsePercepcionOtrosYGratuito()
    {
        $xml = file_get_contents(__DIR__.'/../Resources/note/notacr-fac.xml');
        $perception = '</sac:AdditionalMonetaryTotal><sac:AdditionalMonetaryTotal>'
            .'<cbc:ID schemeID="01">2001</cbc:ID><sac:ReferenceAmount currencyID="PEN">100.00</sac:ReferenceAmount>'
            .'<cbc:PayableAmount currencyID="PEN">2.00</cbc:PayableAmount><sac:TotalAmount currencyID="PEN">102.00</sac:TotalAmount>'
            .'</sac:AdditionalMonetaryTotal>';
        $otros = '<cac:TaxTotal><cbc:TaxAmount currencyID="PEN">3.50</cbc:TaxAmount><cac:TaxSubtotal>'
            .'<cbc:TaxAmount currencyID="PEN">3.50</cbc:TaxAmount><cac:TaxCategory><cac:TaxScheme>'
            .'<cbc:ID>9999</cbc:ID><cbc:Name>OTROS</cbc:Name><cbc:TaxTypeCode>OTH</cbc:TaxTypeCode>'
            .'</cac:TaxScheme></cac:TaxCategory></cac:TaxSubtotal></cac:TaxTotal><cac:LegalMonetaryTotal>';
        $xml = preg_replace('#</sac:AdditionalMonetaryTotal>#', $perception, $xml, 1);
        $xml = preg_replace('#<cac:LegalMonetaryTotal>#', $otros, $xml, 1);
        $xml = preg_replace('#<cbc:PriceTypeCode>01</cbc:PriceTypeCode>#', '<cbc:PriceTypeCode>02</cbc:PriceTypeCode>', $xml, 1);

        /**@var $note Note */
        $note = (new NoteParser())->parse($xml);

        $perception = $note->getPerception();
        $this->assertSame(['01', 2.0, 100.0, 102.0], [$perception->getCodReg(), $perception->getMto(),
            $perception->getMtoBase(), $perception->getMtoTotal()]);
        $this->assertSame(3.5, $note->getSumOtrosCargos());
        $this->assertSame(98.0, $note->getDetails()[0]->getMtoValorGratuito());
    }

    public function testParseContrato()
    {
        $parser = new NoteParser();
        $dir = __DIR__ . '/../Resources/note/';

        /**@var $obj Note */
        $obj = $parser->parse(file_get_contents($dir.'notacr-fac-contrato.xml'));
        $contrato = $obj->getContrato();
        $this->assertNotNull($contrato);
        $this->assertSame(['CCE-2026-014', '1', 'CONSORCIO VIAL DEL SUR', 35.5],
            [$contrato->getNumero(), $contrato->getTipo(), $contrato->getDescripcion(), $contrato->getPorcentaje()]);
        $participante = $obj->getParticipantes()[0];
        $this->assertSame(['6', '20601234567', 'CONSTRUCTORA ANDINA S.A.C.'],
            [$participante->getTipoDoc(), $participante->getNumDoc(), $participante->getRznSocial()]);

        /**@var $without Note */
        $without = $parser->parse(file_get_contents($dir.'notacr-fac.xml'));
        $this->assertNull($without->getContrato());
        $this->assertNull($without->getParticipantes());
    }

    public function testCreditNoteSfs()
    {
        $parser = new NoteParser();
        $xml = file_get_contents(__DIR__ . '/../Resources/note/20480072872-07-FB99-00001.xml');
        /**@var $obj Note */
        $obj = $parser->parse($xml);

        $this->assertEquals('07', $obj->getTipoDoc());
        $this->assertEquals('FB99', $obj->getSerie());
        $this->assertLessThanOrEqual(8, strlen($obj->getCorrelativo()));
        $this->assertNotEmpty($obj->getTipDocAfectado());
        $this->assertNotEmpty($obj->getNumDocfectado());
        $this->assertNotEmpty($obj->getCodMotivo());
        $this->assertGreaterThan(0, count($obj->getDetails()));
    }

    public function testDebitNoteTest()
    {
        $parser = new NoteParser();

        $xml = file_get_contents(__DIR__ . '/../Resources/note/notadb-fac.xml');
        /**@var $obj Note */
        $obj = $parser->parse($xml);

        $this->assertEquals('08', $obj->getTipoDoc());
        $this->assertEquals('F001', $obj->getSerie());
        $this->assertLessThanOrEqual(8, strlen($obj->getCorrelativo()));
        $this->assertNotEmpty($obj->getTipDocAfectado());
        $this->assertNotEmpty($obj->getNumDocfectado());
        $this->assertNotEmpty($obj->getCodMotivo());
        $this->assertGreaterThan(0, count($obj->getDetails()));
    }

    public function testCreditNoteSunatSol()
    {
        $parser = new NoteParser();
        $xml = file_get_contents(__DIR__ . '/../Resources/note/NOTA_CREDITOE001-27.XML');
        /**@var $obj Note */
        $obj = $parser->parse($xml);

        $this->assertEquals('07', $obj->getTipoDoc());
        $this->assertEquals('E001', $obj->getSerie());
        $this->assertLessThanOrEqual(8, strlen($obj->getCorrelativo()));
        $this->assertNotEmpty($obj->getTipDocAfectado());
        $this->assertNotEmpty($obj->getNumDocfectado());
        $this->assertNotEmpty($obj->getCodMotivo());
        $this->assertGreaterThan(0, count($obj->getDetails()));
        $this->assertNotNull($obj->getCompany());
        $this->assertNotNull($obj->getCompany()->getAddress());
        $this->assertNotEmpty($obj->getCompany()->getAddress()->getDireccion());
        $this->assertNotEmpty($obj->getCompany()->getAddress()->getUbigueo());
    }
}