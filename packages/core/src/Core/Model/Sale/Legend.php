<?php
/**
 * Created by PhpStorm.
 * User: Giansalex
 * Date: 17/07/2017
 * Time: 23:34.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Legend.
 */
class Legend
{
    /**
     * @var string
     */
    private ?string $codigo = null;

    /**
     * @var string
     */
    private ?string $valor = null;

    /**
     * @return string
     */
    public function getCodigo(): ?string
    {
        return $this->codigo;
    }

    /**
     * @param string $codigo
     *
     * @return Legend
     */
    public function setCodigo(?string $codigo): Legend
    {
        $this->codigo = $codigo;

        return $this;
    }

    /**
     * @return string
     */
    public function getValor(): ?string
    {
        return $this->valor;
    }

    /**
     * @param string $valor
     *
     * @return Legend
     */
    public function setValor(?string $valor): Legend
    {
        $this->valor = $valor;

        return $this;
    }
}
