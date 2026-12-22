<?php

declare(strict_types=1);

namespace Tests\Greenter\XmlParser;

use DateTime;
use DateTimeZone;
use Greenter\Model\Company\Address;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;
use Greenter\Xml\Builder\RetentionBuilder;
use Greenter\XmlParser\RetentionParser;
use Greenter\XmlParser\XmlParserException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Generator\RetentionStore;
use Tests\Fixtures\GeneratorFactory;

/**
 * Comprobante de retención: XML generado por greenter/xml => modelo => el mismo XML, y XML reales.
 */
class RetentionParserTest extends TestCase
{
    /**
     * @dataProvider retentionProvider
     */
    public function testRoundTrip(callable $customize): void
    {
        $retention = $this->createRetention();
        $customize($retention);
        $xml = $this->build($retention);

        /** @var Retention $parsed */
        $parsed = (new RetentionParser())->parse($xml);

        $this->assertSame($xml, $this->build($parsed));
    }

    public function retentionProvider(): array
    {
        return [
            'retención' => [function (Retention $retention) {
            }],
            'direcciones, nombre comercial, redondeo y nota de crédito' => [function (Retention $retention) {
                $this->customize($retention);
            }],
            'dirección sin país ni observación' => [function (Retention $retention) {
                $retention->setObservacion(null)
                    ->getEmisor()->setDomicilio((new Address())->setUbigeo('150101')->setDireccion('AV LIMA 123')->setPais(null));
            }],
        ];
    }

    public function testFields(): void
    {
        $retention = $this->createRetention();
        $this->customize($retention);

        /** @var Retention $parsed */
        $parsed = (new RetentionParser())->parse($this->build($retention));

        $this->assertSame(['R001', '123', '01', 3.0, 10.0, 200.0, 0.02, 'NOTA EXTRA'], [$parsed->getSerie(), $parsed->getCorrelativo(),
            $parsed->getRegimen(), $parsed->getTasa(), $parsed->getTotalRetenido(), $parsed->getTotalPagado(), $parsed->getRedondeo(),
            $parsed->getObservacion()]);
        // greenter/xml escribe la fecha y hora en la hora de Perú; el parser las lee en esa misma zona.
        $this->assertSame('2026-12-02 23:45:10 America/Lima', $parsed->getFechaEmision()->format('Y-m-d H:i:s e'));

        $address = $parsed->getEmisor()->getDomicilio();
        $this->assertSame(['040101', 'CALLE MERCADERES 120', 'CERCADO', 'AREQUIPA', 'AREQUIPA REGIÓN', 'YANAHUARA', 'PE'], [
            $address->getUbigeo(), $address->getDireccion(), $address->getUrbanizacion(), $address->getProvincia(),
            $address->getDepartamento(), $address->getDistrito(), $address->getPais(),
        ]);
        $proveedor = $parsed->getProveedor();
        $this->assertSame(['6', '20000000001', 'EMPRESA 1 S.A.C.', 'EMPRESA UNO'], [$proveedor->getTipoDoc(), $proveedor->getNumDoc(),
            $proveedor->getRazonSocial(), $proveedor->getNombreComercial()]);

        [$factura, $nota] = $parsed->getItems();
        $this->assertSame(['01', 'F001-1', 'USD', 210.0, 10.0, 200.0], [$factura->getTipoDoc(), $factura->getNumero(),
            $factura->getMoneda(), $factura->getTotal(), $factura->getRetenido(), $factura->getNetoPagar()]);
        $this->assertSame('2026-12-01', $factura->getFechaRetencion()->format('Y-m-d'));
        $this->assertSame(['USD', 'PEN', 3.756, '2026-12-01'], [$factura->getTipoCambio()->getMonedaOrigen(),
            $factura->getTipoCambio()->getMonedaDestino(), $factura->getTipoCambio()->getFactor(),
            $factura->getTipoCambio()->getFecha()->format('Y-m-d')]);
        $this->assertSame([1, 'USD', 100.0, '2026-11-30'], [$factura->getPago()->getNumero(), $factura->getPago()->getMoneda(),
            $factura->getPago()->getMonto(), $factura->getPago()->getFecha()->format('Y-m-d')]);

        // Sin sac:SUNATRetentionInformation los datos de la retención quedan en null.
        $this->assertSame(['07', 'FC01-1'], [$nota->getTipoDoc(), $nota->getNumero()]);
        $this->assertNull($nota->getRetenido());
        $this->assertNull($nota->getNetoPagar());
        $this->assertNull($nota->getFechaRetencion());
        $this->assertNull($nota->getTipoCambio());
        $this->assertNull($nota->getPago());
    }

    /**
     * @dataProvider providerDocs
     */
    public function testParseDoc(string $filename): void
    {
        /** @var Retention $obj */
        $obj = (new RetentionParser())->parse(file_get_contents($filename));

        $this->assertMatchesRegularExpression('/^[R][0-9A-Z]{3}$/', $obj->getSerie());
        $this->assertMatchesRegularExpression('/^\d+$/', $obj->getCorrelativo());
        $this->assertNotNull($obj->getEmisor());
        $this->assertNotNull($obj->getProveedor());
        $this->assertGreaterThan(0, count($obj->getItems()));

        foreach ($obj->getItems() as $detail) {
            $this->assertNotEmpty($detail->getTipoDoc());
            $this->assertNotEmpty($detail->getNumero());
            $this->assertNotNull($detail->getFechaEmision());
            $this->assertIsFloat($detail->getTotal());
            $pago = $detail->getPago();
            if ($pago !== null) {
                $this->assertGreaterThan(0, $pago->getNumero());
                $this->assertNotNull($pago->getFecha());
            }
            if ($detail->getTipoDoc() === '07') {
                $this->assertNull($detail->getRetenido());
                $this->assertNull($detail->getFechaRetencion());
            } else {
                $this->assertIsFloat($detail->getRetenido());
                $this->assertIsFloat($detail->getNetoPagar());
            }
        }
    }

    public function testNotRetention(): void
    {
        $this->expectException(XmlParserException::class);

        (new RetentionParser())->parse('<Perception xmlns="urn:sunat:names:specification:ubl:peru:schema:xsd:Perception-1"/>');
    }

    public function providerDocs(): array
    {
        return array_map(fn ($file) => [$file], glob(__DIR__.'/../Resources/retention/*.xml'));
    }

    private function customize(Retention $retention): void
    {
        $lima = new DateTimeZone('America/Lima');
        $retention->setFechaEmision(new DateTime('2026-12-02 23:45:10', $lima))
            ->setRedondeo(0.02)
            ->getEmisor()->setNombreComercial('GREENTER')
            ->setDomicilio((new Address())->setUbigeo('040101')->setDireccion('CALLE MERCADERES 120')->setUrbanizacion('CERCADO')
                ->setProvincia('AREQUIPA')->setDepartamento('AREQUIPA REGIÓN')->setDistrito('YANAHUARA'));
        $retention->getProveedor()->setNombreComercial('EMPRESA UNO');

        $factura = $retention->getItems()[0];
        $factura->setMoneda('USD')
            ->setFechaRetencion(new DateTime('2026-12-01', $lima))
            ->setPago((new Payment())->setNumero(1)->setMoneda('USD')->setMonto(100)->setFecha(new DateTime('2026-11-30', $lima)))
            ->setTipoCambio((new ExchangeRate())->setMonedaOrigen('USD')->setMonedaDestino('PEN')->setFactor(3.756)
                ->setFecha(new DateTime('2026-12-01', $lima)));
        $nota = (new RetentionDetail())
            ->setTipoDoc('07')
            ->setNumero('FC01-1')
            ->setFechaEmision(new DateTime('2026-11-29', $lima))
            ->setMoneda('PEN')
            ->setTotal(-50);
        $retention->setItems([$factura, $nota]);
    }

    private function createRetention(): Retention
    {
        /** @var Retention $retention */
        $retention = (new GeneratorFactory())->create(RetentionStore::class)->create();

        return $retention;
    }

    private function build(Retention $retention): string
    {
        return (string)(new RetentionBuilder(['cache' => false, 'strict_variables' => true]))->build($retention);
    }
}
