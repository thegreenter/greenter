<?php

declare(strict_types=1);

namespace Tests\Greenter\CpeValidator\Xml;

use DOMDocument;
use Greenter\CpeValidator\Resolver\TypeResolverInterface;
use Greenter\CpeValidator\Resolver\XslPathResolver;
use Greenter\CpeValidator\Xml\CpeValidator;
use Greenter\CpeValidator\Entity\CpeError;
use Greenter\CpeValidator\Entity\ErrorLevel;
use Greenter\CpeValidator\Xml\XslException;
use Greenter\CpeValidator\Xml\XslValidatorInterface;
use PHPUnit\Framework\TestCase;
use Tests\Greenter\CpeValidator\Factory\CpeValidatorFactory;

class CpeValidatorTest extends TestCase
{
    /**
     * @var CpeValidator
     */
    private $validator;

    protected function setUp(): void
    {
        $factory = new CpeValidatorFactory();
        $this->validator = $factory->create(__DIR__ . '/../../Resources');
    }

    public function testValid()
    {
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
<cbc:UBLVersionID>2.1</cbc:UBLVersionID>
</Invoice>
XML;

        $errors = $this->validator->validateFromXml('2000000001-01-F001-1.xml', $xml);

        $this->assertCount(0, $errors);
    }

    public function testValidWithoutXslSet()
    {
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2">
</ApplicationResponse>
XML;

        $errors = $this->validator->validateFromXml('2000000001-01-F001-1.xml', $xml);

        $this->assertCount(1, $errors);
    }

    public function testNotFoundXslRule()
    {
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2">
</ApplicationResponse>
XML;
        $resolverStub = $this->createMock(TypeResolverInterface::class);
        $resolverStub->method('getType')->willReturn('00');

        $validator = new CpeValidator($resolverStub, new XslPathResolver(__DIR__), $this->createMock(XslValidatorInterface::class));

        $errors = $validator->validateFromXml('2000000001-01-F001-1.xml', $xml);

        $this->assertCount(1, $errors);
    }

    public function testValidWithErrors()
    {
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
<cbc:UBLVersionID>2.0</cbc:UBLVersionID>
</Invoice>
XML;

        $doc = new DOMDocument();
        $doc->loadXML($xml);
        $errors = $this->validator->validate('2000000001-01-F001-1.xml', $doc);

        $this->assertNotEmpty($errors);
        $error = $errors[0];
        $this->assertEquals(ErrorLevel::EXCEPTION, $error->getLevel());
        $this->assertNotEmpty($error->getCode());
        $this->assertStringContainsString('UBLVersion', $error->getNodePath());
        $this->assertEquals('2.0', $error->getNodeValue());
    }

    public function testMissingXslFile(): void
    {
        $validator = (new CpeValidatorFactory())->create(__DIR__.'/no-existe');

        $this->expectException(XslException::class);
        $this->expectExceptionMessage('ValidaExprRegFactura-2.0.1.xsl');
        $validator->validateFromXml('2000000001-01-F001-1.xml', '<Invoice/>');
    }

    /**
     * Casos de regresión de thegreenter/sunat-xsl-reglas con sus XSL reales.
     *
     * Uso: SUNAT_XSL_REGLAS=/ruta/sunat-xsl-reglas vendor/bin/phpunit --group manual packages/cpe-validator/tests
     *
     * @group manual
     */
    public function testSunatRules(): void
    {
        $root = (string)getenv('SUNAT_XSL_REGLAS');
        if (!is_file($root.'/tests/casos.json')) {
            $this->markTestSkipped('Definir SUNAT_XSL_REGLAS con la ruta de thegreenter/sunat-xsl-reglas.');
        }

        $cases = json_decode((string)file_get_contents($root.'/tests/casos.json'), true);
        $failures = [];
        foreach ([true, false] as $stopOnFirstError) {
            $validator = (new CpeValidatorFactory())
                ->create($root.'/sunat_archivos/sfs/VALI/commons/xsl/validation', $stopOnFirstError);

            foreach ($cases as $case) {
                $xml = (string)file_get_contents($root.'/tests/fixtures/'.$case['archivo']);
                $codes = array_map(
                    static fn (CpeError $e) => ($e->getLevel() === ErrorLevel::EXCEPTION ? 'ERR-' : 'OBS-').$e->getCode(),
                    $validator->validateFromXml($case['nombreArchivo'], $xml)
                );
                $expected = $case['esperado'] ?? null;
                if ($expected === null ? $codes !== [] : !in_array($expected, $codes, true)) {
                    $failures[] = $case['archivo'].': esperado '.($expected ?? 'válido').', obtenido '.implode(',', $codes);
                }
            }
        }

        $this->assertNotEmpty($cases);
        $this->assertSame([], $failures);
    }
}
