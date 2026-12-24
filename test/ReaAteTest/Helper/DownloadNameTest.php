<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\DownloadName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DownloadNameTest extends TestCase
{
    public function testUsaElTituloDelRecursoYLaExtension(): void
    {
        $this->assertSame('El agua en Canarias.pdf', (new DownloadName())('El agua en Canarias', null, 'pdf'));
    }

    public function testConVariosFicherosAnadeElTituloDelMedio(): void
    {
        $this->assertSame(
            'El agua en Canarias - Guía docente.pdf',
            (new DownloadName())('El agua en Canarias', 'Guía docente', 'pdf')
        );
    }

    public function testNoRepiteElTituloDelMedioSiCoincideConElDelRecurso(): void
    {
        $this->assertSame(
            'El agua en Canarias.pdf',
            (new DownloadName())('El agua en Canarias', ' el agua en canarias ', 'pdf')
        );
    }

    public function testNoRepiteElTituloDelMedioSiEsElNombreDelFichero(): void
    {
        // Omeka titles a media without a title after its source file name.
        $this->assertSame(
            'El agua en Canarias.pdf',
            (new DownloadName())('El agua en Canarias', 'scan_0012.pdf', 'pdf')
        );
    }

    /** @return array<string, array{string, string}> */
    public static function titulosConCaracteresProblematicos(): array
    {
        return [
            'barras y dos puntos' => ['Agua: ciclo 1/2', 'Agua - ciclo 1-2.pdf'],
            'reservados windows'  => ['¿Qué es "REA"? <guía>|*', '¿Qué es REA guía.pdf'],
            'saltos y tabuladores' => ["Línea uno\n\tLínea dos", 'Línea uno Línea dos.pdf'],
            'puntos y espacios finales' => ['Tema 1. ...  ', 'Tema 1.pdf'],
        ];
    }

    #[DataProvider('titulosConCaracteresProblematicos')]
    public function testLimpiaCaracteresNoValidosEnNombresDeFichero(string $title, string $expected): void
    {
        $this->assertSame($expected, (new DownloadName())($title, null, 'pdf'));
    }

    public function testRecortaTitulosLargosSinPartirCaracteres(): void
    {
        $name = (new DownloadName())(str_repeat('á', 300), null, 'pdf');

        $this->assertSame(DownloadName::MAX_BASE_LENGTH + 4, mb_strlen($name));
        $this->assertStringEndsWith('á.pdf', $name);
        $this->assertTrue(mb_check_encoding($name, 'UTF-8'));
    }

    public function testExtensionEnMinusculasYSinCaracteresRaros(): void
    {
        $this->assertSame('Mapa.png', (new DownloadName())('Mapa', null, 'PNG'));
        $this->assertSame('Mapa', (new DownloadName())('Mapa', null, 'p/n g'));
    }

    public function testSinExtensionNoAnadePunto(): void
    {
        $this->assertSame('Mapa', (new DownloadName())('Mapa', null, null));
        $this->assertSame('Mapa', (new DownloadName())('Mapa', null, ''));
    }

    public function testQuitaLosControlesBidireccionales(): void
    {
        // U+202E shows «Fichafdp.exe» as «Fichaexe.pdf» in a file manager.
        $this->assertSame('Fichafdp.zip', (new DownloadName())("Ficha\u{202E}fdp\u{2066}\u{061C}", null, 'zip'));
    }

    public function testSinTituloUtilizableDevuelveNull(): void
    {
        // The caller then keeps a bare download attribute: the stored name.
        $this->assertNull((new DownloadName())('', null, 'pdf'));
        $this->assertNull((new DownloadName())(' :/?* ', null, 'pdf'));
    }
}
