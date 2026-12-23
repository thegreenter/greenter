<?php

declare(strict_types=1);

namespace Greenter\Cpe;

/**
 * Opciones de la conexión. Sin valor, se usa la configuración de PHP.
 */
final class Connection
{
    /**
     * @param int|null    $timeout        Segundos de espera de la respuesta, por defecto `default_socket_timeout`
     * @param int|null    $connectTimeout Segundos de espera para conectar, por defecto `default_socket_timeout`
     * @param string|null $caFile         Ruta de un archivo PEM con las CA de confianza, reemplaza a las del sistema
     *
     * @throws CpeException Si algún dato no es válido
     */
    public function __construct(
        public readonly ?int $timeout = null,
        public readonly ?int $connectTimeout = null,
        public readonly ?string $caFile = null
    ) {
        if (($timeout !== null && $timeout < 1) || ($connectTimeout !== null && $connectTimeout < 1)) {
            throw new CpeException('Los tiempos de espera deben ser de 1 segundo o más.');
        }
        if ($caFile !== null && !(is_file($caFile) && is_readable($caFile))) {
            throw new CpeException("No se puede leer el archivo de CA '$caFile'.");
        }
    }
}
