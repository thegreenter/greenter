<?php

declare(strict_types=1);

namespace Greenter\XmlUtils;

/**
 * Namespaces de los XML UBL de SUNAT.
 */
final class UblNs
{
    public const CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    public const CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';
    public const EXT = 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2';
    public const DS = 'http://www.w3.org/2000/09/xmldsig#';
    public const SAC = 'urn:sunat:names:specification:ubl:peru:schema:xsd:SunatAggregateComponents-1';

    /**
     * Prefijo => namespace.
     */
    public const PREFIXES = [
        'cac' => self::CAC,
        'cbc' => self::CBC,
        'ext' => self::EXT,
        'ds' => self::DS,
        'sac' => self::SAC,
    ];

    private function __construct()
    {
    }
}
