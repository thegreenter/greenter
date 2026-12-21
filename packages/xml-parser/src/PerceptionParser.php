<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DOMElement;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;

/**
 * Comprobante de percepción (UBL 2.0, cbc:CustomizationID 1.0).
 *
 * Lee los campos que genera la plantilla perception de greenter/xml: el XML generado desde el resultado es igual al
 * original.
 */
class PerceptionParser extends AbstractRetentionParser
{
    /**
     * @param mixed $value
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es un comprobante de percepción
     */
    public function parse($value): ?DocumentInterface
    {
        $xml = $this->loadReader($value, 'Perception');
        [$serie, $correlativo] = $this->getSerieCorrelativo();

        $details = [];
        foreach ($xml->getNodes('sac:SUNATPerceptionDocumentReference') as $node) {
            /** @var DOMElement $node */
            $details[] = $this->getDetail($node);
        }

        return (new Perception())
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($this->getFechaEmision())
            ->setIndExcepcional($xml->getValue('sac:ExceptionalIndicator'))
            ->setEmisor($this->getCompany())
            ->setCliente($this->getProveedor())
            ->setRegimen($xml->getValue('sac:SUNATPerceptionSystemCode'))
            ->setTasa($this->getAmount('sac:SUNATPerceptionPercent'))
            ->setObservacion($xml->getValue('cbc:Note'))
            ->setTotalPercibido($this->getAmount('cbc:TotalInvoiceAmount'))
            ->setTotalCobrado($this->getAmount('sac:SUNATTotalCashed'))
            ->setRedondeo($this->getAmount('cbc:PayableRoundingAmount'))
            ->setItems($details);
    }

    /**
     * Documento relacionado. Sin sac:SUNATPerceptionInformation (ejm: nota de crédito), los datos de la percepción
     * quedan en null.
     */
    private function getDetail(DOMElement $node): PerceptionDetail
    {
        $ref = $this->getReference($node);
        $detail = (new PerceptionDetail())
            ->setTipoDoc($ref['tipoDoc'])
            ->setNumDoc($ref['numDoc'])
            ->setFechaEmision($ref['fechaEmision'])
            ->setTotal($ref['total'])
            ->setMoneda($ref['moneda'])
            ->setCobro($this->getPayment($node));

        $info = $this->reader->getNode('sac:SUNATPerceptionInformation', $node);
        if ($info !== null) {
            $detail->setPercibido($this->getAmount('sac:SUNATPerceptionAmount', $info))
                ->setFechaPercepcion($this->getDateValue('sac:SUNATPerceptionDate', $info))
                ->setNetoCobrar($this->getAmount('sac:SUNATNetTotalCashed', $info))
                ->setTipoCambio($this->getTipoCambio($info));
        }

        return $detail;
    }
}
