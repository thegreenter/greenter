<?php

declare(strict_types=1);

namespace Greenter;

use Greenter\Ws\Api\ApiFactory;
use Greenter\Ws\Api\GreSender;
use Greenter\Ws\Api\InMemoryStore;
use Greenter\Factory\GreSenderResolver;
use Greenter\Factory\XmlBuilderResolver;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Processor\DocumentProcessor;
use Greenter\Processor\SignedXmlSigner;
use Greenter\Processor\SignerNotConfigurableException;
use Greenter\Processor\XmlSignerInterface;
use Greenter\Services\Api\TokenStoreInterface;
use Greenter\Sunat\GRE\Api\AuthApi;
use Greenter\Sunat\GRE\Configuration;
use Greenter\XMLSecLibs\Sunat\SignedXml;
use GuzzleHttp\Client;

class Api
{
    private ApiFactory $factory;
    private XmlSignerInterface $signer;
    /**
     * Firmador por defecto, null si se inyectó otro firmador.
     */
    private ?SignedXml $signedXml = null;
    private ?string $lastXml = null;
    private ?XmlBuilderResolver $builderResolver = null;
    private ?DocumentProcessor $processor = null;

    private array $credentials = [];
    private array $defaultEndpoints = [
        'auth' => Configuration::HOST_SEGURIDAD,
        'cpe' => Configuration::HOST_CPE,
    ];

    /**
     * Twig Render Options.
     */
    private array $options = ['autoescape' => 'html'];

    /**
     * @param array|null $endpoints Endpoints `auth` y `cpe` (por defecto los de producción), no aplica con `$factory`
     * @param ApiFactory|null $factory
     * @param XmlSignerInterface|null $signer Firmador XML, por defecto `SignedXml` (configurar con `setCertificate()`)
     * @param TokenStoreInterface|null $tokenStore Almacén del token de acceso, por defecto en memoria (solo dura la
     *                                             petición); usar uno persistente para reutilizar el token entre
     *                                             peticiones. No aplica con `$factory`
     */
    public function __construct(
        ?array $endpoints = null,
        ?ApiFactory $factory = null,
        ?XmlSignerInterface $signer = null,
        ?TokenStoreInterface $tokenStore = null
    ) {
        $this->factory = $factory ?? $this->createApiFactory(
            $endpoints ?? $this->defaultEndpoints,
            $tokenStore ?? new InMemoryStore()
        );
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
     *
     * @return Api
     */
    public function setBuilderOptions(array $options): Api
    {
        $this->options = array_merge($this->options, $options);
        $this->getBuilderResolver()->setOptions($this->options);

        return $this;
    }

    /**
     * @param string $clientId
     * @param string $secret
     *
     * @return Api
     */
    public function setApiCredentials(string $clientId, string $secret): Api
    {
        $this->credentials['client_id'] = $clientId;
        $this->credentials['client_secret'] = $secret;
        $this->processor = null;

        return $this;
    }

    /**
     * Set Clave SOL de usuario secundario.
     *
     * @param string $ruc
     * @param string $user
     * @param string $password
     *
     * @return Api
     */
    public function setClaveSOL(string $ruc, string $user, string $password): Api
    {
        $this->credentials['username'] = $ruc.$user;
        $this->credentials['password'] = $password;
        $this->processor = null;

        return $this;
    }

    /**
     * Certificado del firmador por defecto (PEM con la clave privada y el certificado).
     *
     * @param string $certificate
     *
     * @return Api
     *
     * @throws SignerNotConfigurableException Si se inyectó otro firmador en el constructor
     */
    public function setCertificate(string $certificate): Api
    {
        if ($this->signedXml === null) {
            throw new SignerNotConfigurableException();
        }

        $this->signedXml->setCertificate($certificate);

        return $this;
    }

    /**
     * Get Last XML Signed.
     *
     * @return string
     */
    public function getLastXml(): ?string
    {
        return $this->lastXml;
    }

    /**
     * Envia comprobante.
     *
     * @param DocumentInterface $document
     *
     * @return BaseResult|null
     */
    public function send(DocumentInterface $document): ?BaseResult
    {
        $processor = $this->getProcessor();
        $this->lastXml = $processor->getXmlSigned($document);

        return $processor->sendXml(get_class($document), $document->getName(), $this->lastXml);
    }

    /**
     * Enviar xml firmado.
     *
     * @param string $name
     * @param string $content
     * @return BaseResult|null
     */
    public function sendXml(string $name, string $content): ?BaseResult
    {
        return $this->getProcessor()->sendXml(Despatch::class, $name, $content);
    }

    /**
     * Consultar el estado del envio.
     *
     * @param string|null $ticket
     * @return StatusResult
     */
    public function getStatus(?string $ticket): StatusResult
    {
        $sender = $this->createSender();

        return $sender->getStatus($ticket);
    }

    /**
     * Resolver de XML builders, permite registrar builders para documentos propios.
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
                $this->createSenderResolver()
            );
        }

        return $this->processor;
    }

    private function createSenderResolver(): GreSenderResolver
    {
        return new GreSenderResolver($this->factory, $this->credentials);
    }

    private function createSender(): GreSender
    {
        /** @var GreSender */
        return $this->createSenderResolver()->find(Despatch::class);
    }

    private function createApiFactory(array $endpoints, TokenStoreInterface $tokenStore): ApiFactory
    {
        $client = new Client();
        $config = new Configuration();

        return new ApiFactory(
            new AuthApi($client, $config->setHost($endpoints['auth'])),
            $client,
            $tokenStore,
            $endpoints['cpe'],
        );
    }
}
