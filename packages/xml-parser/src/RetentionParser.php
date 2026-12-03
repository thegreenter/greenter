<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;

/**
 * Comprobante de retención (UBL 2.0, cbc:CustomizationID 1.0).
 *
 * Lee los campos que genera la plantilla retention de greenter/xml: el XML generado desde el resultado es igual al
 * original.
 */
class RetentionParser extends AbstractRetentionParser
{
    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es un comprobante de retención
     */
    public function parse($value): ?DocumentInterface
    {
        $xml = $this->loadReader($value, 'Retention');
        [$serie, $correlativo] = $this->getSerieCorrelativo();

        $details = [];
        foreach ($xml->getNodes('sac:SUNATRetentionDocumentReference') as $node) {
            /** @var DOMElement $node */
            $details[] = $this->getDetail($node);
        }

        return (new Retention())
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($this->getFechaEmision())
            ->setCompany($this->getCompany())
            ->setProveedor($this->getProveedor())
            ->setRegimen($xml->getValue('sac:SUNATRetentionSystemCode'))
            ->setTasa($this->getAmount('sac:SUNATRetentionPercent'))
            ->setObservacion($xml->getValue('cbc:Note'))
            ->setImpRetenido($this->getAmount('cbc:TotalInvoiceAmount'))
            ->setImpPagado($this->getAmount('sac:SUNATTotalPaid'))
            ->setRedondeo($this->getAmount('cbc:PayableRoundingAmount'))
            ->setDetails($details);
    }

    /**
     * Documento relacionado. Sin sac:SUNATRetentionInformation (ejm: nota de crédito), los datos de la retención
     * quedan en null.
     */
    private function getDetail(DOMElement $node): RetentionDetail
    {
        $ref = $this->getReference($node);
        $detail = (new RetentionDetail())
            ->setTipoDoc($ref['tipoDoc'])
            ->setNumDoc($ref['numDoc'])
            ->setFechaEmision($ref['fechaEmision'])
            ->setImpTotal($ref['impTotal'])
            ->setMoneda($ref['moneda'])
            ->setPagos($this->getPayments($node));

        $info = $this->reader->getNode('sac:SUNATRetentionInformation', $node);
        if ($info !== null) {
            $detail->setImpRetenido($this->getAmount('sac:SUNATRetentionAmount', $info))
                ->setFechaRetencion($this->getDateValue('sac:SUNATRetentionDate', $info))
                ->setImpPagar($this->getAmount('sac:SUNATNetTotalPaid', $info))
                ->setTipoCambio($this->getTipoCambio($info));
        }

        return $detail;
    }
}
