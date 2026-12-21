<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 17/07/2017
 * Time: 23:39.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Document.
 */
class Document
{
    /**
     * @var string
     */
    private ?string $tipo = null;

    /**
     * @var string
     */
    private ?string $numero = null;

    /**
     * @return string
     */
    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    /**
     * @param string $tipo
     *
     * @return Document
     */
    public function setTipo(?string $tipo): Document
    {
        $this->tipo = $tipo;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumero(): ?string
    {
        return $this->numero;
    }

    /**
     * @param string $numero
     *
     * @return Document
     */
    public function setNumero(?string $numero): Document
    {
        $this->numero = $numero;

        return $this;
    }
}
