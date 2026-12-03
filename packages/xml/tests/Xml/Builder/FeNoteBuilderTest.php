<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 19/07/2017
 * Time: 04:14 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Xml\Builder;

use Tests\Fixtures\Generator\NoteStore;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\Note;
use PHPUnit\Framework\TestCase;

/**
 * Class FeNoteBuilderTest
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

    /**
     * Un atributo de línea cuyo valor es '0' se escribe también en las notas, como en la factura;
     * sin valor (null), no se escribe el cbc:Value.
     *
     * @dataProvider tiposDeNota
     */
    public function testAtributoDeLineaConValorCero(string $tipo)
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $note->setTipoDoc($tipo);
        $note->setUblVersion('2.1');
        $note->getDetails()[0]->setAtributos([
            (new DetailAttribute())->setCode('7022')->setName('Indicador de bien normalizado')->setValue('0'),
            (new DetailAttribute())->setCode('7020')->setName('Partida arancelaria'),
        ]);

        $xml = $this->build($note);

        $this->assertMatchesRegularExpression('#<cbc:NameCode[^>]*>7022</cbc:NameCode>\s*<cbc:Value>0</cbc:Value>#', $xml);
        $this->assertDoesNotMatchRegularExpression('#<cbc:NameCode[^>]*>7020</cbc:NameCode>\s*<cbc:Value>#', $xml);
        $this->assertSchema($xml);
    }

    public function testNoteFilename()
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);

        $this->assertEquals($this->getFilename($note), $note->getName());
    }

    public function tiposDeNota()
    {
        return [['07'], ['08']];
    }

    private function getFilename(Note $note)
    {
        $parts = [
            $note->getCompany()->getRuc(),
            $note->getTipoDoc(),
            $note->getSerie(),
            $note->getCorrelativo(),
        ];

        return join('-', $parts);
    }
}
