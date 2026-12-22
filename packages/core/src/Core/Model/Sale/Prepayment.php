<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 27/09/2017
 * Time: 08:21 PM.
 */

declare(strict_types=1);

namespace Greenter\Model\Sale;

/**
 * Class Prepayment.
 */
class Prepayment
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
     * @var float
     */
    private ?float $total = null;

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
     * @return Prepayment
     */
    public function setTipo(?string $tipo): Prepayment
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
     * @return Prepayment
     */
    public function setNumero(?string $numero): Prepayment
    {
        $this->numero = $numero;

        return $this;
    }

    /**
     * @return float
     */
    public function getTotal(): ?float
    {
        return $this->total;
    }

    /**
     * @param float $total
     *
     * @return Prepayment
     */
    public function setTotal(?float $total): Prepayment
    {
        $this->total = $total;

        return $this;
    }
}
