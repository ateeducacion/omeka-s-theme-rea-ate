<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\WordForms;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WordFormsTest extends TestCase
{
    public static function searches(): array
    {
        return [
            ['volcanes', ['volcán', 'volcane']],
            ['volcán', ['volcanes']],
            ['Imágenes', ['imágen', 'imágene']],
            ['peces', ['pez', 'pece']],
            ['pez', []],
            ['raíz', ['raíces']],
            ['animales', ['animal', 'animale']],
            ['clases', ['clás', 'clase']],
            ['paisajes', ['paisaj', 'paisaje']],
            ['nombres', ['nombre']],
            ['calles verdes', ['calle verde']],
            ['animal', ['animales']],
            ['planta', ['plantas']],
            ['plantas marinas', ['planta marina']],
            ['mar', []],
            ['"volcanes"', []],
            ['agua -mar', []],
            ['el ciclo del agua en Canarias', []],
            ['', []],
        ];
    }

    #[DataProvider('searches')]
    public function testOffersTheOtherNumber(string $text, array $variants): void
    {
        $this->assertSame($variants, WordForms::variants($text));
    }
}
