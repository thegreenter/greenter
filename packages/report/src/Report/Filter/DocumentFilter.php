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
use Greenter\SunatCatalog\Source;

/**
 * Filtro Twig `catalog`: descripción de un código de los catálogos de SUNAT (greenter/sunat-catalog), primero en los
 * de los comprobantes electrónicos y luego en los de la guía de remisión.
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
    ];

    /**
     * Catálogos por defecto, compartidos entre instancias: cada HtmlReport crea su propio filtro y así los datos de
     * cada catálogo se cargan una sola vez por proceso.
     *
     * @var list<Catalogs>|null
     */
    private static ?array $defaultCatalogs = null;

    /**
     * @var list<Catalogs>
     */
    private array $catalogs;

    /**
     * @param Catalogs ...$catalogs Catálogos en orden de búsqueda (por defecto, los de Source::Cpe y Source::Gre)
     */
    public function __construct(Catalogs ...$catalogs)
    {
        $this->catalogs = $catalogs !== [] ? array_values($catalogs) : self::getDefaultCatalogs();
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

        foreach ($this->catalogs as $catalogs) {
            $description = $catalogs->getDescription($code, $value);
            if ($description !== null) {
                return in_array($code, self::UPPERCASE, true) ? mb_strtoupper($description, 'UTF-8') : $description;
            }
        }

        return '';
    }

    /**
     * @return list<Catalogs>
     */
    private static function getDefaultCatalogs(): array
    {
        return self::$defaultCatalogs ??= [new Catalogs(Source::Cpe), new Catalogs(Source::Gre)];
    }
}
