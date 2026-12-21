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
    private ?string $tipoDoc = null;

    /**
     * @var string
     */
    private ?string $numDoc = null;

    /**
     * @var float
     */
    private ?float $total = null;

    /**
     * @return string
     */
    public function getTipoDoc(): ?string
    {
        return $this->tipoDoc;
    }

    /**
     * @param string $tipoDoc
     *
     * @return Prepayment
     */
    public function setTipoDoc(?string $tipoDoc): Prepayment
    {
        $this->tipoDoc = $tipoDoc;

        return $this;
    }

    /**
     * @return string
     */
    public function getNumDoc(): ?string
    {
        return $this->numDoc;
    }

    /**
     * @param string $numDoc
     *
     * @return Prepayment
     */
    public function setNumDoc(?string $numDoc): Prepayment
    {
        $this->numDoc = $numDoc;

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
