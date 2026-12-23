<?php

declare(strict_types=1);

namespace Greenter\Ws\Api;

use Closure;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\Error;
use Greenter\Model\Response\StatusResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Services\SenderInterface;
use Greenter\Services\StatusServiceInterface;
use Greenter\Sunat\GRE\Api\CpeApiInterface;
use Greenter\Sunat\GRE\ApiException;
use Greenter\Sunat\GRE\Model\CpeDocument;
use Greenter\Sunat\GRE\Model\CpeDocumentArchivo;
use Greenter\Sunat\GRE\Model\CpeError;
use Greenter\Sunat\GRE\Model\CpeErrorValidation;
use Greenter\Sunat\GRE\Model\StatusResponse;
use Greenter\Ws\Reader\CdrZipReader;
use Greenter\Ws\Services\CustomErrorCodes;
use Greenter\Ws\Zip\CompressInterface;
use Greenter\Ws\Zip\ZipFly;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Envío y consulta de estado con el API REST de SUNAT (guía de remisión electrónica).
 *
 * Los errores del API, incluido el de autenticación al obtener el token, se informan en el resultado.
 */
class GreSender implements SenderInterface, StatusServiceInterface
{
    private const OAUTH_CREDENTIALS_ERRORS = ['access_denied', 'invalid_client', 'invalid_grant', 'unauthorized_client'];

    /**
     * @var CpeApiInterface|Closure(): CpeApiInterface
     */
    private CpeApiInterface|Closure $api;
    private CompressInterface $compressor;
    private CdrZipReader $cdrReader;

    /**
     * @param CpeApiInterface|Closure(): CpeApiInterface $api API autenticado, o una función que lo crea al
     *                                                         primer envío (ejm: `fn() => $factory->create(...)`),
     *                                                         así los errores de autenticación se informan en el resultado
     */
    public function __construct(
        CpeApiInterface|Closure $api,
        ?CompressInterface $compressor = null,
        ?CdrZipReader $cdrReader = null
    ) {
        $this->api = $api;
        $this->compressor = $compressor ?? new ZipFly();
        $this->cdrReader = $cdrReader ?? new CdrZipReader();
    }

    public function send(?string $filename, ?string $content): ?BaseResult
    {
        $result = new SummaryResult();
        try {
            $zipContent = (string)$this->compressor->compress($filename.'.xml', $content);
            $document = (new CpeDocument())
                ->setArchivo((new CpeDocumentArchivo())
                    ->setNomArchivo($filename.'.zip')
                    ->setArcGreZip(base64_encode($zipContent))
                    ->setHashZip(hash('sha256', $zipContent))
                );
            $response = $this->getApi()->enviarCpe((string)$filename, $document);
            $result
                ->setTicket($response->getNumTicket())
                ->setSuccess(true);
        } catch (ApiException $e) {
            $result->setError($this->processException($e));
        }

        return $result;
    }

    public function getStatus(?string $ticket): StatusResult
    {
        $result = new StatusResult();
        try {
            $response = $this->getApi()->consultarEnvio((string)$ticket);

            return $this->processResponse($response);
        } catch (ApiException $e) {
            $result->setError($this->processException($e));
        }

        return $result;
    }

    /**
     * @throws ApiException
     */
    private function getApi(): CpeApiInterface
    {
        if ($this->api instanceof Closure) {
            $this->api = ($this->api)();
        }

        return $this->api;
    }

    /**
     * @param StatusResponse $status
     * @return StatusResult
     */
    private function processResponse(StatusResponse $status): StatusResult
    {
        $code = $status->getCodRespuesta();

        $result = new StatusResult();
        $result->setCode($code);

        $isPending = $code === StatusResponse::COD_EN_PROCESO;
        if ($isPending) {
            $result->setError(new Error($code, 'En proceso'));

            return $result;
        }

        $isCompleted = $code === StatusResponse::COD_OK || $code === StatusResponse::COD_ERROR;
        if ($isCompleted) {
            if ($status->getError()) {
                $result->setError(
                    new Error(
                        $status->getError()->getNumError(),
                        $status->getError()->getDesError()
                    )
                );
            }

            if ($status->getIndCdrGenerado() === '1') {
                $cdrZip = base64_decode((string)$status->getArcCdr());
                $result
                    ->setSuccess(true)
                    ->setCdrResponse($this->cdrReader->read($cdrZip))
                    ->setCdrZip($cdrZip);
            }
        }

        return $result;
    }

    private function processException(ApiException $ex): Error
    {
        $resp = $ex->getResponseObject();
        $error = match (true) {
            $ex->getCode() === 401 || $this->isAuthenticationError($ex) => new Error(CustomErrorCodes::UNAUTHORIZED_CODE, CustomErrorCodes::UNAUTHORIZED_API_MSG),
            $ex->getCode() === 422 && $resp instanceof CpeErrorValidation => $this->getValidationError($resp),
            $ex->getCode() === 500 && $resp instanceof CpeError => new Error($resp->getCod(), $resp->getMsg()),
            $this->isConnectionError($ex) => new Error(CustomErrorCodes::CONNECTION_CODE, $ex->getMessage()),
            default => null,
        };

        return $error ?? (new Error('API', $ex->getMessage()))->setHttpStatus($ex->getCode() ?: null);
    }

    /**
     * SUNAT rechaza las credenciales al obtener el token con un HTTP 400 `access_denied`, formato de error de OAuth.
     */
    private function isAuthenticationError(ApiException $ex): bool
    {
        if ($ex->getCode() !== 400) {
            return false;
        }

        $body = json_decode((string)$ex->getResponseBody(), true);

        return is_array($body) && in_array($body['error'] ?? null, self::OAUTH_CREDENTIALS_ERRORS, true);
    }

    /**
     * El cliente HTTP falló sin recibir una respuesta.
     */
    private function isConnectionError(ApiException $ex): bool
    {
        return $ex->getPrevious() instanceof GuzzleException && $ex->getResponseBody() === null;
    }

    /**
     * Primer error de validación (HTTP 422).
     */
    private function getValidationError(CpeErrorValidation $resp): ?Error
    {
        $errors = (array)$resp->getErrors();
        $first = reset($errors);

        return $first instanceof CpeError ? new Error($first->getCod(), $first->getMsg()) : null;
    }
}
