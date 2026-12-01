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
use Greenter\Model\Sale\Note;
use PHPUnit\Framework\TestCase;

/**
 * Notas de crédito y débito en UBL 2.0 (formato heredado, la versión por defecto es 2.1).
 */
class FeNoteBuilderTest extends TestCase
{
    use FeBuilderTrait;
    use XsdValidatorTrait;

    public function testCreateXmlCreditNote()
    {
        $note = $this->createDocument(NoteStore::class);
        $note->setUblVersion('2.0');

        $xml = $this->build($note);

        $this->assertNotEmpty($xml);
        $this->assertSchema($xml);
    }

    public function testCreateXmlDebitNote()
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $note->setTipoDoc('08')->setUblVersion('2.0');

        $xml = $this->build($note);

        $this->assertNotEmpty($xml);
        $this->assertSchema($xml);
    }

    public function testNoteFilename()
    {
        /**@var $note Note*/
        $note = $this->createDocument(NoteStore::class);
        $filename = $note->getName();

        $this->assertEquals($this->getFilename($note), $filename);
    }

    private function getFileName(Note $note)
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