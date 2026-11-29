<?php

declare(strict_types=1);

namespace Greenter\Core\Validator;

/**
 * Interface ErrorCodeProviderInterface.
 */
interface ErrorCodeProviderInterface
{
    /**
     * @return array<string, string>|null Mensajes por código de error
     */
    public function getAll(): ?array;

    /**
     * @param string $code
     *
     * @return string
     */
    public function getValue(?string $code): ?string;
}
