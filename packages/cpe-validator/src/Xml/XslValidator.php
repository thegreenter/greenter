<?php

declare(strict_types=1);

namespace Greenter\CpeValidator\Xml;

use DOMDocument;
use Error;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Parser\ResultParserInterface;
use InvalidArgumentException;
use LibXMLError;
use XSLTProcessor;

class XslValidator implements XslValidatorInterface
{
    /**
     * Código libxml de los mensajes de libxslt, tanto xsl:message como errores de ejecución.
     */
    private const XSLT_MESSAGE_CODE = 1;

    /**
     * @var DOMDocument|null
     */
    private $xslDocument;

    /**
     * @var ResultParserInterface
     */
    private $errorParser;

    private bool $stopOnFirstError;

    /**
     * XslValidator constructor.
     *
     * @param ResultParserInterface $errorParser
     * @param bool $stopOnFirstError true: se detiene en el primer error, como SUNAT (las observaciones no detienen
     *                               la validación); false: devuelve todos los errores y observaciones
     */
    public function __construct(ResultParserInterface $errorParser, bool $stopOnFirstError = true)
    {
        $this->errorParser = $errorParser;
        $this->stopOnFirstError = $stopOnFirstError;
    }

    public function setXsl(DOMDocument $xslDocument)
    {
        $this->xslDocument = $xslDocument;
    }

    /**
     * @param string $filename
     * @param DOMDocument $document
     *
     * @return CpeError[]
     *
     * @throws XslException Si el XSL no se puede compilar o falla al ejecutarse
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter) set_error_handler() exige el parámetro $level
     */
    public function validate(string $filename, DOMDocument $document): array
    {
        if ($this->xslDocument === null) {
            throw new InvalidArgumentException('XslDocument no set');
        }

        $warnings = [];
        $state = libxml_use_internal_errors(true);
        libxml_clear_errors();
        // PHP informa con avisos las funciones no registradas y las expresiones regulares inválidas
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $proc = $this->createProcessor($this->xslDocument, $filename);
            $proc->transformToXml($document);
            $messages = libxml_get_errors();
        } catch (Error $e) {
            // Desde PHP 8.4 una función no registrada lanza Error en lugar de un aviso
            throw new XslException('Error al ejecutar el XSL: '.$e->getMessage(), 0, $e);
        } finally {
            restore_error_handler();
            libxml_clear_errors();
            libxml_use_internal_errors($state);
        }

        $this->checkExecution($messages, $warnings);

        return $this->getErrors($messages);
    }

    private function createProcessor(DOMDocument $xsl, string $filename): XSLTProcessor
    {
        $proc = new XSLTProcessor();

        if (!$proc->importStylesheet($xsl)) {
            $details = array_map(static fn (LibXMLError $error): string => $error->message, libxml_get_errors());

            throw $this->createException('No se puede compilar el XSL', $details);
        }

        $proc->registerPHPFunctions(['preg_match']);
        $proc->setParameter('', 'nombreArchivoEnviado', $filename);
        $proc->setParameter('', 'motorRegex', 'php');
        $proc->setParameter('', 'detenerEnError', $this->stopOnFirstError ? 'si' : 'no');

        return $proc;
    }

    /**
     * Con un error de ejecución quedan reglas sin evaluar: el resultado no es confiable.
     *
     * @param LibXMLError[] $messages
     * @param string[] $warnings
     */
    private function checkExecution(array $messages, array $warnings): void
    {
        $failed = $warnings !== [];
        $details = $warnings;
        foreach ($messages as $message) {
            if ($message->code !== self::XSLT_MESSAGE_CODE || str_starts_with($message->message, 'runtime error')) {
                $failed = true;
            }

            if ($this->errorParser->parse($message->message) === null) {
                $details[] = $message->message;
            }
        }

        if ($failed) {
            throw $this->createException('Error al ejecutar el XSL', $details);
        }
    }

    /**
     * @param string[] $details
     */
    private function createException(string $message, array $details): XslException
    {
        return new XslException($message.': '.implode(' ', array_map('trim', $details)));
    }

    /**
     * @param LibXMLError[] $messages
     *
     * @return CpeError[]
     */
    private function getErrors(array $messages): array
    {
        $errors = [];
        foreach ($messages as $message) {
            $error = $this->errorParser->parse($message->message);

            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }
}
