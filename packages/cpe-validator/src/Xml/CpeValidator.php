<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Xml;

use DOMDocument;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Entity\ErrorLevel;
use Greenter\CpeValidator\Resolver\RuleResolverInterface;
use Greenter\CpeValidator\Resolver\TypeResolverInterface;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;

class CpeValidator implements ValidatorInterface
{
    /**
     * @var TypeResolverInterface
     */
    private $typeResolver;

    /**
     * @var RuleResolverInterface
     */
    private $ruleResolver;

    /**
     * @var XslValidatorInterface
     */
    private $xslValidator;

    /**
     * CpeValidator constructor.
     * @param TypeResolverInterface $typeResolver
     * @param RuleResolverInterface $ruleResolver
     * @param XslValidatorInterface $xslValidator
     */
    public function __construct(TypeResolverInterface $typeResolver, RuleResolverInterface $ruleResolver, XslValidatorInterface $xslValidator)
    {
        $this->typeResolver = $typeResolver;
        $this->ruleResolver = $ruleResolver;
        $this->xslValidator = $xslValidator;
    }

    /**
     * @param string $filename
     * @param string $xml
     * @return CpeError[]
     *
     * @throws InvalidXmlException Si el contenido no es un XML válido
     */
    public function validateFromXml(string $filename, string $xml): array
    {
        return $this->validate($filename, (new XmlLoader())->load($xml));
    }

    /**
     * @param string $filename
     * @param DOMDocument $document
     * @return CpeError[]
     */
    public function validate(string $filename, DOMDocument $document): array
    {
        $type = $this->typeResolver->getType($document);

        if ($type === null) {
            return [
                (new CpeError())
                    ->setCode('0305')
                    ->setLevel(ErrorLevel::EXCEPTION)
            ];
        }

        $rulePath = $this->ruleResolver->getPath($type);
        if ($rulePath === null) {
            return [
                (new CpeError())
                    ->setCode('0305')
                    ->setLevel(ErrorLevel::EXCEPTION)
            ];
        }

        $xslDoc = new DOMDocument();
        $xslDoc->load($rulePath);

        $this->xslValidator->setXsl($xslDoc);

        return $this->xslValidator->validate($filename, $document);
    }
}
