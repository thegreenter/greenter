<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Factory;

use Greenter\CpeValidator\Parser\ErrorResultParser;
use Greenter\CpeValidator\Resolver\XmlTypeResolver;
use Greenter\CpeValidator\Resolver\XslPathResolver;
use Greenter\CpeValidator\Xml\CpeValidator;
use Greenter\CpeValidator\Xml\XslValidator;

class CpeValidatorFactory
{
    public function create(string $xslBasePath, bool $stopOnFirstError = true): CpeValidator
    {
        $typeResolver = new XmlTypeResolver();
        $rulePathResolver = new XslPathResolver($xslBasePath);
        $xslValidator = new XslValidator(new ErrorResultParser(), $stopOnFirstError);

        return new CpeValidator($typeResolver, $rulePathResolver, $xslValidator);
    }
}