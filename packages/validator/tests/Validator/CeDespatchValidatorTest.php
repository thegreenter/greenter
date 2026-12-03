<?php
/**
 * Created by PhpStorm.
 * User: Administrador
 * Date: 09/08/2017
 * Time: 03:18 PM
 */

declare(strict_types=1);

namespace Tests\Greenter\Validator;

use Greenter\Model\Despatch\Despatch;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\DespatchStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Guía de remisión 2022: el vehículo y los conductores van en el envío, no en el transportista.
 */
class CeDespatchValidatorTest extends TestCase
{
    use ValidatorTrait;

    public function testValidateDespatch()
    {
        $errors = $this->getValidator()->validate($this->getDespatch());

        $this->assertEquals(0, $errors->count());
    }

    public function testTransportista()
    {
        $despatch = $this->getDespatch();
        $this->assertNotNull($despatch->getEnvio()->getTransportista());

        $despatch->getEnvio()->getTransportista()->setNumDoc('');
        $errors = $this->getValidator()->validate($despatch);

        $this->assertEquals(1, $errors->count());
        $this->assertEquals('envio.transportista.numDoc', $errors->get(0)->getPropertyPath());
    }

    public function testNotValidDespatch()
    {
        $despatch = $this->getDespatch();
        $despatch->setSerie('T0001')
            ->setDetails([]);
        $despatch->getEnvio()->setCodTraslado(null);

        $errors = $this->getValidator()->validate($despatch);

        $paths = array_map(fn ($error) => $error->getPropertyPath(), iterator_to_array($errors));
        sort($paths);
        $this->assertSame(['details', 'envio.codTraslado', 'serie'], $paths);
    }

    private function getDespatch(): Despatch
    {
        /** @var Despatch $despatch */
        $despatch = (new GeneratorFactory())->create(DespatchStore::class)->create();
        // El cliente compartido de los fixtures no tiene ubigeo en su dirección.
        $despatch->getDestinatario()->getAddress()->setUbigueo('150101');

        return $despatch;
    }
}
