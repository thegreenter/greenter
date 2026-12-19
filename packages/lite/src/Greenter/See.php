<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 16/10/2017
 * Time: 04:23 PM.
 */

declare(strict_types=1);

namespace Greenter;

use Exception;
use Greenter\Factory\WsSenderResolver;
use Greenter\Factory\XmlBuilderResolver;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Processor\DocumentProcessor;
use Greenter\Processor\SignedXmlSigner;
use Greenter\Processor\SignerNotConfigurableException;
use Greenter\Processor\XmlSignerInterface;
use Greenter\Core\Validator\ErrorCodeProviderInterface;
use Greenter\Ws\Builder\DocumentNoSupportException;
use Greenter\Ws\Reader\XmlFilenameExtractor;
use Greenter\Ws\Reader\XmlReaderException;
use Greenter\Ws\Resolver\XmlTypeResolver;
use Greenter\Ws\Services\ExtService;
use Greenter\Ws\Services\SoapClient;
use Greenter\XMLSecLibs\Sunat\SignedXml;
use Greenter\XmlUtils\InvalidXmlException;
use Greenter\XmlUtils\XmlLoader;

/**
 * Sistema de Emision del Contribuyente.
 *
 * Fachada sobre DocumentProcessor (construir XML => firmar => enviar) para los servicios SOAP de SUNAT.
 *
 * Class See
 */
class See
{
    /**
     * @var SoapClient
     */
    private $wsClient;

    /**
     * @var XmlSignerInterface
     */
    private $signer;

    /**
     * Firmador por defecto, null si se inyectó otro firmador.
     *
     * @var SignedXml|null
     */
    private $signedXml;

    /**
     * @var ErrorCodeProviderInterface|null
     */
    private $codeProvider;

    /**
     * Twig Render Options.
     *
     * @var array
     */
    private $options = ['autoescape' => 'html'];

    /**
     * @var XmlBuilderResolver|null
     */
    private $builderResolver;

    /**
     * @var WsSenderResolver|null
     */
    private $senderResolver;

    /**
     * @var DocumentProcessor|null
     */
    private $processor;

    /**
     * Ultimo xml firmado.
     *
     * @var string|null
     */
    private $lastXml;

    /**
     * See constructor.
     *
     * @param SoapClient|null         $wsClient Cliente SOAP, por defecto verifica el certificado TLS de SUNAT.
     * @param XmlSignerInterface|null $signer   Firmador XML, por defecto `SignedXml` (configurar con `setCertificate()`),
     *                                          ejm: `SignedXmlSigner::fromCertificate($pem)` o un firmador propio (HSM)
     */
    public function __construct(?SoapClient $wsClient = null, ?XmlSignerInterface $signer = null)
    {
        $this->wsClient = $wsClient ?? new SoapClient();
        if ($signer === null) {
            $this->signedXml = new SignedXml();
            $signer = new SignedXmlSigner($this->signedXml);
        }
        $this->signer = $signer;
    }

    /**
     * Set Xml Builder Options.
     *
     * @param array $options
     */
    public function setBuilderOptions(array $options)
    {
        $this->options = array_merge($this->options, $options);
        $this->getBuilderResolver()->setOptions($this->options);
    }

    /**
     * @param string $directory
     */
    public function setCachePath(?string $directory)
    {
        $this->options['cache'] = empty($directory) ? false : $directory;
        $this->getBuilderResolver()->setOptions($this->options);
    }

    /**
     * Certificado del firmador por defecto (PEM con la clave privada y el certificado).
     *
     * @param string $certificate
     *
     * @throws SignerNotConfigurableException Si se inyectó otro firmador en el constructor
     */
    public function setCertificate(string $certificate)
    {
        if ($this->signedXml === null) {
            throw new SignerNotConfigurableException();
        }

        $this->signedXml->setCertificate($certificate);
    }

    /**
     * @param string $user
     * @param string $password
     */
    public function setCredentials(string $user, string $password)
    {
        $this->wsClient->setCredentials($user, $password);
    }

    /**
     * Set Clave SOL de usuario secundario.
     *
     * @param string $ruc
     * @param string $user
     * @param string $password
     */
    public function setClaveSOL(string $ruc, string $user, string $password)
    {
        $this->wsClient->setCredentials($ruc.$user, $password);
    }

    /**
     * @param string $service
     */
    public function setService(?string $service)
    {
        $this->wsClient->setService($service);
    }

    /**
     * Set error code provider.
     *
     * @param ErrorCodeProviderInterface|null $codeProvider
     */
    public function setCodeProvider(?ErrorCodeProviderInterface $codeProvider)
    {
        $this->codeProvider = $codeProvider;
        $this->senderResolver = null;
        $this->processor = null;
    }

    /**
     * Get signed xml from document.
     *
     * @param DocumentInterface $document
     *
     * @return null|string
     */
    public function getXmlSigned(DocumentInterface $document): ?string
    {
        $this->lastXml = $this->getProcessor()->getXmlSigned($document);

        return $this->lastXml;
    }

    /**
     * Envia documento.
     *
     * @param DocumentInterface $document
     *
     * @return BaseResult|null
     */
    public function send(DocumentInterface $document): ?BaseResult
    {
        $xml = (string)$this->getXmlSigned($document);

        return $this->sendXml(get_class($document), $document->getName(), $xml);
    }

    /**
     * Envia xml generado.
     *
     * @param string $type Document Type
     * @param string $name Xml Name
     * @param string $xml  Xml Content
     *
     * @return BaseResult|null
     */
    public function sendXml(string $type, string $name, string $xml): ?BaseResult
    {
        // Valida el tipo de documento (DocumentNoSupportException si no está soportado)
        $this->getBuilderResolver()->find($type);

        return $this->getProcessor()->sendXml($type, $name, $xml);
    }

    /**
     * Envia XML generado previamente.
     *
     * @param string $xmlContent
     *
     * @return BaseResult|null
     *
     * @throws XmlReaderException          Si el contenido no es un XML válido
     * @throws DocumentNoSupportException  Si el XML no es un comprobante soportado
     * @throws Exception
     */
    public function sendXmlFile(string $xmlContent): ?BaseResult
    {
        try {
            $doc = (new XmlLoader())->load($xmlContent);
        } catch (InvalidXmlException $e) {
            throw new XmlReaderException('El contenido no es un XML válido.', 0, $e);
        }

        $type = (new XmlTypeResolver())->getType($doc);
        if (empty($type)) {
            throw new DocumentNoSupportException('Tipo de comprobante no soportado: '.$doc->documentElement->localName);
        }

        $name = (new XmlFilenameExtractor())->getFilename($doc);

        return $this->sendXml($type, $name, $xmlContent);
    }

    /**
     * @param string|null $ticket
     *
     * @return StatusResult
     * @throws Exception
     */
    public function getStatus(?string $ticket): StatusResult
    {
        $sender = new ExtService();
        $sender->setClient($this->wsClient);
        $sender->setCodeProvider($this->codeProvider);

        return $sender->getStatus($ticket);
    }

    /**
     * Ultimo XML firmado (getXmlSigned o send).
     *
     * @return string|null
     */
    public function getLastXml(): ?string
    {
        return $this->lastXml;
    }

    /**
     * Procesador de documentos (construir XML => firmar => enviar) con la configuración actual.
     *
     * @return DocumentProcessor
     */
    public function getProcessor(): DocumentProcessor
    {
        if ($this->processor === null) {
            $this->processor = new DocumentProcessor(
                $this->getBuilderResolver(),
                $this->signer,
                $this->getSenderResolver()
            );
        }

        return $this->processor;
    }

    /**
     * Resolver de XML builders, permite registrar builders para documentos propios.
     *
     * Los builders se reutilizan entre envíos (y con ellos el entorno Twig).
     *
     * @return XmlBuilderResolver
     */
    public function getBuilderResolver(): XmlBuilderResolver
    {
        if ($this->builderResolver === null) {
            $this->builderResolver = new XmlBuilderResolver($this->options);
        }

        return $this->builderResolver;
    }

    private function getSenderResolver(): WsSenderResolver
    {
        if ($this->senderResolver === null) {
            $this->senderResolver = new WsSenderResolver($this->wsClient, $this->codeProvider);
        }

        return $this->senderResolver;
    }
}
