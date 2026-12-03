<?php

declare(strict_types=1);

namespace Greenter\XmlParser;

use DateTime;
use DOMElement;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Retention\Exchange;
use Greenter\Model\Retention\Payment;
use Greenter\Parser\DocumentParserInterface;
use Greenter\XmlUtils\XPathReader;

/**
 * Lectura común del comprobante de retención y de percepción (UBL 2.0, cbc:CustomizationID 1.0).
 *
 * Lee los campos que generan las plantillas retention y perception de greenter/xml: el XML generado desde el
 * resultado es igual al original. Las fechas se interpretan en la hora de Perú (America/Lima).
 *
 * @internal
 */
abstract class AbstractRetentionParser implements DocumentParserInterface
{
    use XmlLoaderTrait;
    use ValueConverterTrait;

    protected XPathReader $reader;

    /**
     * @param mixed  $value
     * @param string $root Elemento raíz esperado
     *
     * @throws XmlParserException Si el contenido no es un XML válido o no es el comprobante esperado
     */
    protected function loadReader($value, string $root): XPathReader
    {
        $this->reader = $this->load($value);
        $element = $this->reader->getRoot();
        if ($element === null || $element->localName !== $root) {
            throw new XmlParserException(sprintf('Se esperaba un comprobante %s.', $root));
        }

        return $this->reader;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    protected function getSerieCorrelativo(): array
    {
        [$serie, $correlativo] = $this->splitId($this->reader->getValue('cbc:ID'), 2);

        return [$serie, $correlativo];
    }

    protected function getFechaEmision(): ?DateTime
    {
        return $this->toDate($this->reader->getValue('cbc:IssueDate'), $this->reader->getValue('cbc:IssueTime'));
    }

    protected function getCompany(): Company
    {
        $xml = $this->reader;
        $party = $xml->getNode('cac:AgentParty');

        return (new Company())
            ->setRuc($xml->getValue('cac:PartyIdentification/cbc:ID', $party))
            ->setNombreComercial($xml->getValue('cac:PartyName/cbc:Name', $party))
            ->setRazonSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setAddress($this->getAddress($party));
    }

    protected function getProveedor(): Client
    {
        $xml = $this->reader;
        $party = $xml->getNode('cac:ReceiverParty');
        $id = $xml->getNode('cac:PartyIdentification/cbc:ID', $party);

        return (new Client())
            ->setTipoDoc($id !== null ? $id->getAttribute('schemeID') : null)
            ->setNumDoc($id !== null ? $id->nodeValue : null)
            ->setNombreComercial($xml->getValue('cac:PartyName/cbc:Name', $party))
            ->setRznSocial($xml->getValue('cac:PartyLegalEntity/cbc:RegistrationName', $party))
            ->setAddress($this->getAddress($party));
    }

    protected function getAmount(string $query, ?DOMElement $context = null): ?float
    {
        return $this->toFloat($this->reader->getValue($query, $context ?? $this->reader->getRoot()));
    }

    /**
     * Documento relacionado: tipo, número, fecha de emisión, importe total y moneda.
     *
     * @return array{tipoDoc: string|null, numDoc: string|null, fechaEmision: DateTime|null, impTotal: float|null, moneda: string|null}
     */
    protected function getReference(DOMElement $node): array
    {
        $xml = $this->reader;
        $id = $xml->getNode('cbc:ID', $node);
        $total = $xml->getNode('cbc:TotalInvoiceAmount', $node);

        return [
            'tipoDoc' => $id !== null ? $id->getAttribute('schemeID') : null,
            'numDoc' => $id !== null ? $id->nodeValue : null,
            'fechaEmision' => $this->toDate($xml->getValue('cbc:IssueDate', $node)),
            'impTotal' => $total !== null ? $this->toFloat($total->nodeValue) : null,
            'moneda' => $total !== null ? $total->getAttribute('currencyID') : null,
        ];
    }

    /**
     * Pagos (retención) o cobros (percepción) del documento relacionado.
     *
     * @return Payment[]|null
     */
    protected function getPayments(DOMElement $node): ?array
    {
        $xml = $this->reader;
        $payments = [];
        foreach ($xml->getNodes('cac:Payment', $node) as $pay) {
            $amount = $xml->getNode('cbc:PaidAmount', $pay);
            $payments[] = (new Payment())
                ->setNumero($this->toInt($xml->getValue('cbc:ID', $pay)))
                ->setMoneda($amount !== null ? $amount->getAttribute('currencyID') : null)
                ->setImporte($amount !== null ? $this->toFloat($amount->nodeValue) : null)
                ->setFecha($this->toDate($xml->getValue('cbc:PaidDate', $pay)));
        }

        return $payments !== [] ? $payments : null;
    }

    protected function getTipoCambio(DOMElement $information): ?Exchange
    {
        $xml = $this->reader;
        $node = $xml->getNode('cac:ExchangeRate', $information);
        if ($node === null) {
            return null;
        }

        return (new Exchange())
            ->setMonedaRef($xml->getValue('cbc:SourceCurrencyCode', $node))
            ->setMonedaObj($xml->getValue('cbc:TargetCurrencyCode', $node))
            ->setFactor($this->toFloat($xml->getValue('cbc:CalculationRate', $node)))
            ->setFecha($this->toDate($xml->getValue('cbc:Date', $node)));
    }

    protected function getDateValue(string $query, DOMElement $context): ?DateTime
    {
        return $this->toDate($this->reader->getValue($query, $context));
    }

    private function getAddress(?DOMElement $party): ?Address
    {
        $xml = $this->reader;
        $node = $party !== null ? $xml->getNode('cac:PostalAddress', $party) : null;
        if ($node === null) {
            return null;
        }

        return (new Address())
            ->setUbigueo($xml->getValue('cbc:ID', $node))
            ->setDireccion($xml->getValue('cbc:StreetName', $node))
            ->setUrbanizacion($xml->getValue('cbc:CitySubdivisionName', $node))
            ->setProvincia($xml->getValue('cbc:CityName', $node))
            ->setDepartamento($xml->getValue('cbc:CountrySubentity', $node))
            ->setDistrito($xml->getValue('cbc:District', $node))
            ->setCodigoPais($xml->getValue('cac:Country/cbc:IdentificationCode', $node));
    }
}
