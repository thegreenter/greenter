<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 19/07/2017
 * Time: 04:14 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder\v21;

use Tests\Fixtures\Generator\NoteStore;
use Greenter\Model\Sale\Note;
use Tests\Greenter\Xml\Builder\FeBuilderTrait;
use Tests\Greenter\Xml\Builder\XsdValidatorTrait;
use PHPUnit\Framework\TestCase;

/**
 * Class FeNoteBuilderTest
 * @package tests\Greenter\Xml\Builder
 */
class FeNoteBuilderTest extends TestCase
{
    use FeBuilderTrait;
    use XsdValidatorTrait;
    use ContratoTrait;

    public function testCreateXmlCreditNote()
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $note->setUblVersion('2.1')
            ->setMtoOperExoneradas(100)
            ->setMtoOperInafectas(50);

        $xml = $this->build($note);

//        file_put_contents('notecr.xml', $xml);
        $this->assertNotEmpty($xml);
        $this->assertSchema($xml);
        $this->assertZeroTaxAmountFormat($xml, 2);
    }

    public function testCreateXmlDebitNote()
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $note->setTipoDoc('08');
        $note->setUblVersion('2.1')
            ->setMtoOperExoneradas(100)
            ->setMtoOperInafectas(50);

        $xml = $this->build($note);

//        file_put_contents('notedb.xml', $xml);
        $this->assertNotEmpty($xml);
        $this->assertSchema($xml);
        $this->assertZeroTaxAmountFormat($xml, 2);
    }

    /**
     * @dataProvider tiposDeNota
     */
    public function testContratoDeColaboracion(string $tipo)
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $note->setTipoDoc($tipo);
        $note->setUblVersion('2.1');

        $this->assertContrato($this->build($this->conContrato($note)));
    }

    public function tiposDeNota()
    {
        return [['07'], ['08']];
    }
}
