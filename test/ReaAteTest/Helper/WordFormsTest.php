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
            ['volcanes', ['volcán']],
            ['volcán', ['volcanes']],
            ['Imágenes', ['imágen']],
            ['peces', ['pez']],
            ['pez', []],
            ['raíz', ['raíces']],
            ['animales', ['animal']],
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
