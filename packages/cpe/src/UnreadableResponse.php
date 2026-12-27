<?php

declare(strict_types=1);

namespace Greenter\Cpe;

use Exception;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\Error as WsError;
use Greenter\Ws\Services\CustomErrorCodes;

/**
 * SUNAT respondió, pero el CDR o el estado no se pueden leer (zip dañado, XML inválido, formato inesperado).
 * El comprobante pudo haberse recibido: se informa en el resultado, que conserva el XML enviado.
 *
 * @internal
 */
final class UnreadableResponse
{
    /**
     * @template T of BaseResult
     *
     * @param T $result
     *
     * @return T
     */
    public static function fill(BaseResult $result, Exception $e): BaseResult
    {
        $result->setError(new WsError(
            CustomErrorCodes::CDR_NOTFOUND_CODE,
            'No se pudo leer la respuesta de SUNAT: '.$e->getMessage()
        ));

        return $result;
    }
}
