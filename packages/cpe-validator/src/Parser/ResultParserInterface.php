<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Parser;

use Greenter\CpeValidator\Entity\CpeError;

interface ResultParserInterface
{
    public function parse(?string $raw): ?CpeError;
}
