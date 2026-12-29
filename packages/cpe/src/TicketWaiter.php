<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Closure;
use Greenter\Ws\Builder\DocumentNoSupportException;

/**
 * Consulta un ticket hasta que SUNAT lo procese, o se agote el tiempo.
 *
 * Detiene el proceso mientras espera: usarlo en comandos o colas, no en una petición web.
 */
final class TicketWaiter
{
    /**
     * @var Closure(int): void
     */
    private readonly Closure $sleep;

    /**
     * @param TicketChecker $checker {@see Sunat}, o lo que consulte el ticket
     * @param int $timeout  Segundos de espera en total. Una consulta ya iniciada no se interrumpe
     * @param int $interval Segundos entre consultas
     * @param (Closure(int): void)|null $sleep Reemplaza la pausa, recibe los segundos
     *
     * @throws CpeException Si los tiempos no son válidos
     */
    public function __construct(
        private readonly TicketChecker $checker,
        private readonly int $timeout = 60,
        private readonly int $interval = 3,
        ?Closure $sleep = null
    ) {
        if ($timeout < 0 || $interval < 1) {
            throw new CpeException('El tiempo de espera no puede ser negativo, y el intervalo debe ser de 1 segundo o más.');
        }

        $this->sleep = $sleep ?? static function (int $seconds): void {
            sleep($seconds);
        };
    }

    /**
     * @param Ticket|string $ticket {@see Result::$ticket}, o su texto (ejm: `fe:1700000000001`)
     *
     * @return Result El de la última consulta. Si se agotó el tiempo sigue `Pending`, o `Failed` con un error que se
     *                puede reintentar: volver a consultar después
     *
     * @throws CpeException               Si el texto del ticket no es válido
     * @throws DocumentNoSupportException Si el servicio del ticket no está soportado
     */
    public function wait(Ticket|string $ticket): Result
    {
        $remaining = (float)$this->timeout;
        while (true) {
            $start = microtime(true);
            $result = $this->checker->status($ticket);
            $remaining -= microtime(true) - $start;

            $isFinal = $result->status !== Status::Pending && $result->error?->retryable !== true;
            if ($isFinal || $remaining <= 0) {
                return $result;
            }

            $pause = min($this->interval, (int)ceil($remaining));
            ($this->sleep)($pause);
            $remaining -= $pause;
        }
    }
}
