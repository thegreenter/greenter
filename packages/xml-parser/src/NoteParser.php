<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 05/10/2017
 * Time: 08:20
 */

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Note;
use Greenter\XmlUtils\XPathReader;

/**
 * Nota de crédito y nota de débito UBL 2.1 (cbc:UBLVersionID 2.1).
 *
 * Lee los campos que generan las plantillas notacr y notadb de greenter/xml: el XML generado desde el
 * resultado es igual al original. Los XML UBL 2.0 no se soportan.
 */
class NoteParser extends AbstractSaleParser
{
    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es una nota UBL 2.1
     */
    public function parse($value): ?DocumentInterface
    {
        $xml = $this->loadReader($value, ['CreditNote', 'DebitNote']);
        $isCredit = $xml->getRoot()->localName === 'CreditNote';

        $note = new Note();
        $note->setTipoDoc($isCredit ? '07' : '08');
        $this->loadSale($note, $isCredit ? 'CreditNoteLine' : 'DebitNoteLine', $isCredit ? 'CreditedQuantity' : 'DebitedQuantity');

        $discrepancy = $xml->getNode('cac:DiscrepancyResponse');
        $note->setCodMotivo($xml->getValue('cbc:ResponseCode', $discrepancy))
            ->setMotivo($xml->getValue('cbc:Description', $discrepancy))
            ->setDocAfectado($this->getDocAfectado($xml, $discrepancy))
            ->setDetraccion($this->getDetraccion());

        $total = $xml->getNode($isCredit ? 'cac:LegalMonetaryTotal' : 'cac:RequestedMonetaryTotal');
        $this->loadMonetaryTotal($note, $total);
        $note->setValorVenta($this->getFloat('cbc:LineExtensionAmount', $total))
            ->setPrecioVenta($this->getFloat('cbc:TaxInclusiveAmount', $total));

        return $note;
    }

    /**
     * Documento que se modifica (cac:BillingReference); null si el XML no informa tipo ni número.
     */
    private function getDocAfectado(XPathReader $xml, ?DOMElement $discrepancy): ?Document
    {
        $ref = 'cac:BillingReference/cac:InvoiceDocumentReference/';
        $tipo = $xml->getValue($ref.'cbc:DocumentTypeCode');
        $numero = $xml->getValue($ref.'cbc:ID') ?? $xml->getValue('cbc:ReferenceID', $discrepancy);
        if ($tipo === null && $numero === null) {
            return null;
        }

        return (new Document())->setTipo($tipo)->setNumero($numero);
    }
}
