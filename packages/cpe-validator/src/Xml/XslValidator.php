<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Xml;

use DOMAttr;
use DOMDocument;
use DOMXPath;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Parser\ResultParserInterface;
use InvalidArgumentException;
use XSLTProcessor;

class XslValidator implements XslValidatorInterface
{
    /**
     * Nombre de XsltFunctions antes de v6, usado en los XSL generados con versiones anteriores.
     */
    private const LEGACY_FUNCTIONS_CLASS = 'Greenter\\Validator\\Xml\\XsltFunctions';

    /**
     * @var DOMDocument
     */
    private $xslDocument;

    /**
     * @var ResultParserInterface
     */
    private $errorParser;

    /**
     * XslValidator constructor.
     *
     * @param ResultParserInterface $errorParser
     */
    public function __construct(ResultParserInterface $errorParser)
    {
        $this->errorParser = $errorParser;
    }

    /**
     * Las llamadas `php:function` a XsltFunctions con el namespace anterior a v6
     * (`Greenter\Validator\Xml\XsltFunctions`) se actualizan al actual.
     */
    public function setXsl(DOMDocument $xslDocument)
    {
        $this->xslDocument = $this->upgradeLegacyFunctions($xslDocument);
    }

    /**
     * @param string $filename
     * @param DOMDocument $document
     *
     * @return CpeError[]
     */
    public function validate(string $filename, DOMDocument $document): array
    {
        if ($this->xslDocument === null) {
            throw new InvalidArgumentException('XslDocument no set');
        }

        $proc = new XsltProcessor();

        $proc->importStylesheet($this->xslDocument);
        $proc->registerPHPFunctions([XsltFunctions::class.'::matches']);
        $proc->setParameter('', 'nombreArchivoEnviado', $filename);

        $state = libxml_use_internal_errors(true);
        $proc->transformToXML($document);

        $errors = $this->getErrors(libxml_get_errors());

        libxml_clear_errors();
        libxml_use_internal_errors($state);

        return $errors;
    }

    private function upgradeLegacyFunctions(DOMDocument $xslDocument): DOMDocument
    {
        $query = sprintf('//@*[contains(., "%s::")]', self::LEGACY_FUNCTIONS_CLASS);
        $nodes = (new DOMXPath($xslDocument))->query($query);
        if ($nodes === false || $nodes->length === 0) {
            return $xslDocument;
        }

        $document = clone $xslDocument;
        foreach ((new DOMXPath($document))->query($query) as $attr) {
            /** @var DOMAttr $attr */
            $attr->value = str_replace(self::LEGACY_FUNCTIONS_CLASS.'::', XsltFunctions::class.'::', $attr->value);
        }

        return $document;
    }

    /**
     * @param \LibXMLError[]|null $xmlErrors
     *
     * @return CpeError[]
     */
    private function getErrors(?array $xmlErrors): array
    {
        $errors = [];
        foreach ($xmlErrors as $xmlError) {
            $error = $this->errorParser->parse($xmlError->message);

            if ($error !== null) {
                $errors[] = $error;
            }

        }

        return $errors;
    }
}
