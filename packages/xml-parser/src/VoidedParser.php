<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use Greenter\Model\Company\Company;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Comunicación de baja (RA) y resumen de reversiones (RR) (UBL 2.0, cbc:CustomizationID 1.0).
 *
 * Lee los campos que genera la plantilla voided de greenter/xml: el XML generado desde el resultado es igual al
 * original. Las fechas se interpretan en la hora de Perú (America/Lima).
 */
class VoidedParser implements DocumentParserInterface
{
    use XmlLoaderTrait;
    use ValueConverterTrait;

    private const REVERSION = 'RR';

    private XPathReader $reader;

    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es una comunicación de baja
     */
    public function parse($value): ?DocumentInterface
    {
        $this->reader = $xml = $this->load($value);
        $root = $xml->getRoot();
        if ($root === null || $root->localName !== 'VoidedDocuments') {
            throw new XmlParserException('Se esperaba una comunicación de baja VoidedDocuments.');
        }

        [$tipo, , $correlativo] = $this->splitId($xml->getValue('cbc:ID'), 3);
        $details = [];
        foreach ($xml->getNodes('sac:VoidedDocumentsLine') as $node) {
            $details[] = (new VoidedDetail())
                ->setTipoDoc($xml->getValue('cbc:DocumentTypeCode', $node))
                ->setSerie($xml->getValue('sac:DocumentSerialID', $node))
                ->setCorrelativo($xml->getValue('sac:DocumentNumberID', $node))
                ->setDesMotivoBaja($xml->getValue('sac:VoidReasonDescription', $node));
        }

        $voided = trim((string)$tipo) === self::REVERSION ? new Reversion() : new Voided();

        return $voided->setCorrelativo($correlativo)
            ->setFecGeneracion($this->toDate($xml->getValue('cbc:ReferenceDate')))
            ->setFecComunicacion($this->toDate($xml->getValue('cbc:IssueDate')))
            ->setCompany($this->getCompany())
            ->setDetails($details);
    }

    private function getCompany(): Company
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:AccountingSupplierParty');

        return (new Company())
            ->setRuc($xml->getValue('cbc:CustomerAssignedAccountID', $node))
            ->setNombreComercial($xml->getValue('cac:Party/cac:PartyName/cbc:Name', $node))
            ->setRazonSocial($xml->getValue('cac:Party/cac:PartyLegalEntity/cbc:RegistrationName', $node));
    }
}
