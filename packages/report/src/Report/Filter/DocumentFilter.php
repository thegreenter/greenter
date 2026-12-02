<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 20/01/2018
 * Time: 12:27 PM.
 */

declare(strict_types=1);

namespace Greenter\Report\Filter;

use Greenter\SunatCatalog\Catalogs;

/**
 * Filtro Twig `catalog`: descripción de un código de los catálogos de SUNAT (greenter/sunat-catalog).
 */
class DocumentFilter
{
    /**
     * Catálogos cuya descripción se muestra en mayúsculas en la representación impresa.
     */
    private const UPPERCASE = ['01', '06', '18', '19'];

    /**
     * Etiquetas propias de la representación impresa, con prioridad sobre la descripción de SUNAT:
     * nombres abreviados ("DNI", "RUC") y monedas, que SUNAT no publica (catálogo 02 = ISO 4217).
     *
     * - 02: símbolo de la moneda.
     * - 021: nombre de la moneda.
     * - 20 "19": motivo de traslado de la GRE que no está en el Excel de reglas de los comprobantes.
     *
     * @var array<string, array<string, string>>
     */
    private const LABELS = [
        '01' => [
            '01' => 'FACTURA',
            '03' => 'BOLETA DE VENTA',
            '07' => 'NOTA DE CRÉDITO',
            '08' => 'NOTA DE DÉBITO',
            '09' => 'GUÍA DE REMISIÓN REMITENTE',
            '20' => 'RETENCIÓN',
            '31' => 'GUÍA DE REMISIÓN TRANSPORTISTA',
            '40' => 'PERCEPCIÓN',
        ],
        '02' => [
            'PEN' => 'S/',
            'USD' => '$',
            'EUR' => '€',
        ],
        '021' => [
            'PEN' => 'SOLES',
            'USD' => 'DÓLARES AMERICANOS',
            'EUR' => 'EUROS',
        ],
        '06' => [
            '0' => 'N/D',
            '1' => 'DNI',
            '6' => 'RUC',
        ],
        '18' => [
            '01' => 'PÚBLICO',
            '02' => 'PRIVADO',
        ],
        '20' => [
            '19' => 'Traslado a zona primaria',
        ],
    ];

    private Catalogs $catalogs;

    public function __construct(?Catalogs $catalogs = null)
    {
        $this->catalogs = $catalogs ?? new Catalogs();
    }

    /**
     * @param mixed $value Código, ejm: "6"
     * @param mixed $code  Catálogo, ejm: "06"
     *
     * @return string Descripción, o cadena vacía si el catálogo o el código no existen
     */
    public function getValueCatalog(mixed $value, mixed $code): ?string
    {
        $value = (string)$value;
        $code = (string)$code;
        if (isset(self::LABELS[$code][$value])) {
            return self::LABELS[$code][$value];
        }

        $description = $this->catalogs->getDescription($code, $value);
        if ($description === null) {
            return '';
        }

        return in_array($code, self::UPPERCASE, true) ? mb_strtoupper($description, 'UTF-8') : $description;
    }
}
