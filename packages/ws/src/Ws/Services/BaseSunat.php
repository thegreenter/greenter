<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 15/07/2017
 * Time: 23:13.
 */

declare(strict_types=1);

namespace Greenter\Ws\Services;

use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\CdrResponse;
use Greenter\Model\Response\Error;
use Greenter\Core\Validator\ErrorCodeProviderInterface;
use Greenter\Ws\Reader\CdrReaderInterface;
use Greenter\Ws\Reader\CdrZipReader;
use Greenter\Ws\Zip\CompressInterface;
use Greenter\Ws\Zip\DecompressInterface;
use Greenter\Ws\Zip\ZipFly;
use SoapFault;

/**
 * Class BaseSunat.
 */
class BaseSunat
{
    const NUMBER_PATTERN = '/[^0-9]+/';

    /**
     * @var WsClientInterface
     */
    private $client;

    /**
     * @var ErrorCodeProviderInterface|null
     */
    private $codeProvider;

    /**
     * @var CompressInterface|null
     */
    private $compressor;

    /**
     * @var DecompressInterface|null
     */
    private $decompressor;

    /**
     * @var CdrReaderInterface|null
     */
    private $cdrReader;

    /**
     * Se crea con el primer CDR y se reutiliza hasta cambiar el descompresor o el lector.
     *
     * @var CdrZipReader|null
     */
    private $cdrZipReader;

    /**
     * Compresión del XML a enviar (por defecto ZipFly).
     *
     * @return $this
     */
    public function setCompressor(?CompressInterface $compressor)
    {
        $this->compressor = $compressor;

        return $this;
    }

    /**
     * Descompresión del CDR recibido (por defecto ZipFly).
     *
     * @return $this
     */
    public function setDecompressor(?DecompressInterface $decompressor)
    {
        $this->decompressor = $decompressor;
        $this->cdrZipReader = null;

        return $this;
    }

    /**
     * Lectura del CDR (por defecto DomCdrReader).
     *
     * @return $this
     */
    public function setCdrReader(?CdrReaderInterface $cdrReader)
    {
        $this->cdrReader = $cdrReader;
        $this->cdrZipReader = null;

        return $this;
    }

    /**
     * @param ErrorCodeProviderInterface|null $codeProvider
     */
    public function setCodeProvider(?ErrorCodeProviderInterface $codeProvider)
    {
        $this->codeProvider = $codeProvider;
    }

    /**
     * @return WsClientInterface
     */
    public function getClient(): WsClientInterface
    {
        return $this->client;
    }

    /**
     * @param WsClientInterface $client
     *
     * @return BaseSunat
     */
    public function setClient(WsClientInterface $client)
    {
        $this->client = $client;

        return $this;
    }

    /**
     * Get error from Fault Exception.
     *
     * @param SoapFault $fault
     *
     * @return Error
     */
    protected function getErrorFromFault(SoapFault $fault)
    {
        if ($this->isUnauthorizedFault($fault)) {
            $error = $this->getErrorByCode(CustomErrorCodes::UNAUTHORIZED_CODE);

            return empty($error->getMessage()) ? $error->setMessage(CustomErrorCodes::UNAUTHORIZED_MSG) : $error;
        }

        $error = $this->getErrorByCode($fault->faultcode, $fault->faultstring);

        if (empty($error->getMessage())) {
            $detail = isset($fault->detail) ? ' | '.json_encode($fault->detail) : '';
            $error->setMessage($fault->faultstring.$detail);
        }

        return $error;
    }

    /**
     * \SoapClient convierte un HTTP 401 sin sobre SOAP en SoapFault('HTTP', 'Unauthorized').
     *
     * @param SoapFault $fault
     *
     * @return bool
     */
    private function isUnauthorizedFault(SoapFault $fault): bool
    {
        return 'HTTP' === $fault->faultcode
            && 0 === strcasecmp(trim($fault->faultstring), 'Unauthorized');
    }

    /**
     * @param string|null $code
     * @param string|null $optional intenta obtener el codigo de este parametro sino $codigo no es válido
     *
     * @return Error
     */
    protected function getErrorByCode(?string $code, ?string $optional = ''): Error
    {
        $error = new Error($code);
        $code = preg_replace(self::NUMBER_PATTERN, '', $code);
        $message = '';

        if (empty($code) && $optional) {
            $code = preg_replace(self::NUMBER_PATTERN, '', $optional);
        }

        if ($code) {
            $message = $this->getMessageError($code);
            $error->setCode($code);
        }

        return $error->setMessage($message);
    }

    /**
     * @param string|null $filename
     * @param string|null $xml
     *
     * @return null|string
     */
    protected function compress(?string $filename, ?string $xml): ?string
    {
        $this->compressor ??= new ZipFly();

        return $this->compressor->compress($filename, $xml);
    }

    /**
     * @param string|null $zipContent
     *
     * @return CdrResponse|null
     */
    protected function extractResponse(?string $zipContent): ?CdrResponse
    {
        $this->cdrZipReader ??= new CdrZipReader($this->decompressor, $this->cdrReader);

        return $this->cdrZipReader->read($zipContent);
    }

    /**
     * @param string|null $code
     *
     * @return null|string
     */
    protected function getMessageError(?string $code): ?string
    {
        if ($this->codeProvider === null) {
            return '';
        }

        return $this->codeProvider->getValue($code);
    }

    protected function isExceptionCode(int $code): bool
    {
        return $code >= 100 && $code <= 1999;
    }

    /**
     * @param BillResult $result
     * @param string|null $code
     */
    protected function loadErrorByCode(BillResult $result, ?string $code): void
    {
        $error = $this->getErrorByCode($code);

        if (empty($error->getMessage()) && $result->getCdrResponse()) {
            $error->setMessage($result->getCdrResponse()->getDescription());
        }

        $result
            ->setSuccess(false)
            ->setError($error);
    }
}
