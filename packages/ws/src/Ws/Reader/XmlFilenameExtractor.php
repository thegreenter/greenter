<?php
/**
 * Created by PhpStorm.
 * User: Soporte
 * Date: 24/01/2019
 * Time: 16:12.
 */

namespace Greenter\Ws\Reader;

use Greenter\XmlUtils\XPathReader;

/**
 * Nombre del archivo del comprobante (RUC-TIPO-SERIE-CORRELATIVO) a partir de su XML.
 */
class XmlFilenameExtractor implements FilenameExtractorInterface
{
    const CONCAT_CHR = '-';

    /**
     * @var XPathReader
     */
    private $reader;

    /**
     * @param \DOMDocument|string $content
     *
     * @return string|null
     *
     * @throws XmlReaderException Si el contenido no es XML o la versión UBL no está soportada
     */
    public function getFilename($content): ?string
    {
        $doc = (new XmlDocumentLoader())->load($content);
        $this->reader = new XPathReader($doc);

        $nameType = $doc->documentElement->localName;
        $ruc = $this->getRuc($nameType);
        $document = $this->reader->getValue('cbc:ID');

        $type = $this->getTypeFromDoc($nameType);
        if (empty($type)) {
            return $ruc.self::CONCAT_CHR.$document;
        }

        return implode(self::CONCAT_CHR, [$ruc, $type, $document]);
    }

    /**
     * @param string $nameType
     * @return null|string
     * @throws XmlReaderException
     */
    private function getRuc($nameType)
    {
        switch ($nameType) {
            case 'Perception':
            case 'Retention':
                return $this->reader->getValue('cac:AgentParty/cac:PartyIdentification/cbc:ID');
            case 'DespatchAdvice':
                return $this->reader->getValue('cac:DespatchSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID')
                    ?? $this->reader->getValue('cac:DespatchSupplierParty/cbc:CustomerAssignedAccountID'); // guía anterior a 2022
            default:
                return $this->getFromUblVersion();
        }
    }

    private function getFromUblVersion()
    {
        $ubl = $this->reader->getValue('cbc:UBLVersionID');
        switch ($ubl) {
            case '2.0':
                return $this->reader->getValue('cac:AccountingSupplierParty/cbc:CustomerAssignedAccountID');
            case '2.1':
                return $this->reader->getValue('cac:AccountingSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID');
            default:
                throw new XmlReaderException("UBL version $ubl no soportada.");
        }
    }

    private function getTypeFromDoc(string $name)
    {
        switch ($name) {
            case 'Invoice':
                return $this->reader->getValue('cbc:InvoiceTypeCode');
            case 'CreditNote':
                return '07';
            case 'DebitNote':
                return '08';
            case 'DespatchAdvice':
                return $this->reader->getValue('cbc:DespatchAdviceTypeCode', null, '09'); // 09: remitente, 31: transportista
            case 'Perception':
                return '40';
            case 'Retention':
                return '20';
            default:
                return '';
        }
    }
}
