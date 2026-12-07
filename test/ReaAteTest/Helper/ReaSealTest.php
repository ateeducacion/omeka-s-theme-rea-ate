<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\ReaSeal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;

class ReaSealTest extends TestCase
{
    public function testLlevaSelloConElValorDerivadoPorOerManager(): void
    {
        $rea = new Item(1, 'Partes de la célula', ['schema:additionalType' => ['Recurso educativo abierto']]);

        $this->assertTrue((new ReaSeal())($rea));
    }

    public function testToleraEspaciosAlrededor(): void
    {
        $rea = new Item(1, 'Partes de la célula', ['schema:additionalType' => ['  Recurso educativo abierto ']]);

        $this->assertTrue((new ReaSeal())($rea));
    }

    public function testBastaConQueUnoDeVariosValoresSeaElSello(): void
    {
        $rea = new Item(1, 'Mapa', ['schema:additionalType' => ['Mapa interactivo', 'Recurso educativo abierto']]);

        $this->assertTrue((new ReaSeal())($rea));
    }

    /** @return array<string, array{array<string, array<Item|string>>}> */
    public static function sinSello(): array
    {
        return [
            'sin la propiedad'      => [[]],
            'otro tipo adicional'   => [['schema:additionalType' => ['Mapa interactivo']]],
            'parecido pero distinto' => [['schema:additionalType' => ['Recurso educativo abierto (pendiente)']]],
            // A licence label never grants the seal: only OERManager's derived value does.
            'solo la licencia'      => [['dcterms:license' => ['CC BY 4.0']]],
            'el sello en otra propiedad' => [['dcterms:type' => ['Recurso educativo abierto']]],
            'un recurso enlazado con ese título' => [[
                'schema:additionalType' => [new Item(9, 'Recurso educativo abierto', [])],
            ]],
        ];
    }

    /** @param array<string, array<Item|string>> $values */
    #[DataProvider('sinSello')]
    public function testSinElValorDerivadoNoLlevaSello(array $values): void
    {
        $this->assertFalse((new ReaSeal())(new Item(1, 'Recurso', $values)));
    }

    public function testSinRecursoNoLlevaSello(): void
    {
        $this->assertFalse((new ReaSeal())(null));
    }
}
