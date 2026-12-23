<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Clave SOL de un usuario secundario con permiso para enviar comprobantes.
 */
final class ClaveSol
{
    /**
     * @param string $user Usuario secundario, sin el RUC
     *
     * @throws CpeException Si algún dato no es válido
     */
    public function __construct(
        public readonly string $ruc,
        public readonly string $user,
        public readonly string $password
    ) {
        if (preg_match('/^\d{11}$/D', $ruc) !== 1) {
            throw new CpeException('El RUC de la Clave SOL debe tener 11 dígitos.');
        }
        if ($user === '' || $password === '') {
            throw new CpeException('El usuario y la contraseña de la Clave SOL son obligatorios.');
        }
    }
}
