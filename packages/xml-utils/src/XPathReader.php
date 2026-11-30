<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use InvalidArgumentException;

/**
 * Consultas XPath sobre un XML UBL.
 *
 * Sin nodo de contexto, las consultas relativas se evalúan desde el elemento raíz (ejm: 'cbc:ID').
 * Los prefijos UBL (cac, cbc, ext, ds, sac) quedan registrados, y el namespace del elemento raíz
 * con el prefijo ROOT_PREFIX (ejm: '/x:Invoice/cbc:ID').
 */
class XPathReader
{
    public const ROOT_PREFIX = 'x';

    private DOMXPath $xpath;

    /**
     * @param DOMDocument $document Documento con elemento raíz (ver XmlLoader)
     */
    public function __construct(DOMDocument $document)
    {
        $this->xpath = new DOMXPath($document);
        foreach (UblNs::PREFIXES as $prefix => $namespace) {
            $this->xpath->registerNamespace($prefix, $namespace);
        }

        $rootNs = $document->documentElement !== null ? $document->documentElement->namespaceURI : null;
        if (!empty($rootNs)) {
            $this->xpath->registerNamespace(self::ROOT_PREFIX, $rootNs);
        }
    }

    /**
     * Carga el XML (ver XmlLoader::load) y crea el lector.
     *
     * @param string|DOMDocument|null $xml
     *
     * @throws InvalidXmlException
     */
    public static function load($xml): self
    {
        return new self(XmlLoader::load($xml));
    }

    public function getXpath(): DOMXPath
    {
        return $this->xpath;
    }

    public function getDocument(): DOMDocument
    {
        return $this->xpath->document;
    }

    public function getRoot(): ?DOMElement
    {
        return $this->xpath->document->documentElement;
    }

    /**
     * Valor del primer nodo encontrado.
     *
     * @param string       $query   Consulta XPath
     * @param DOMNode|null $context Nodo de contexto (por defecto el elemento raíz)
     * @param string|null  $default Valor si no hay resultados
     */
    public function getValue(string $query, ?DOMNode $context = null, ?string $default = null): ?string
    {
        $nodes = $this->getNodes($query, $context);

        return $nodes->length > 0 ? $nodes->item(0)->nodeValue : $default;
    }

    /**
     * Primer elemento encontrado.
     */
    public function getNode(string $query, ?DOMNode $context = null): ?DOMElement
    {
        $node = $this->getNodes($query, $context)->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    /**
     * @return DOMNodeList<DOMNode>
     *
     * @throws InvalidArgumentException Si la consulta XPath no es válida
     */
    public function getNodes(string $query, ?DOMNode $context = null): DOMNodeList
    {
        $nodes = @$this->xpath->query($query, $context ?? $this->getRoot());
        if ($nodes === false) {
            throw new InvalidArgumentException("Consulta XPath inválida: $query");
        }

        return $nodes;
    }
}
