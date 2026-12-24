<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\CurriculumTerms;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class CurriculumTermsTest extends TestCase
{
    private function terms(): CurriculumTerms
    {
        return (new CurriculumTerms())->setView(new Renderer());
    }

    public function testCountsWithTheWordsOfTheTermOrItsLabel(): void
    {
        $this->assertSame('1 saber', $this->terms()->count('lrmi:teaches', 1));
        $this->assertSame('3 criterios', $this->terms()->count('schema:assesses', 3));
        $this->assertSame('Destrezas (2)', $this->terms()->count('ex:skills', 2, 'Destrezas'));
        $this->assertSame('ex:skills (2)', $this->terms()->count('ex:skills', 2));
    }

    public function testSummaryAddsUpTheSubjectsAndLeavesOutTheOrphanRow(): void
    {
        $rows = [
            ['orphan' => false, 'aligned' => ['lrmi:teaches' => ['a', 'b'], 'lrmi:assesses' => ['c']]],
            ['orphan' => false, 'aligned' => ['lrmi:teaches' => ['d']]],
            ['orphan' => true, 'aligned' => ['lrmi:assesses' => ['e']]],
        ];
        $this->assertSame('2 materias, 3 saberes, 2 criterios', $this->terms()->summary($rows));
        $this->assertSame('1 materia', $this->terms()->summary([['orphan' => false]]));
        $this->assertSame('', $this->terms()->summary([['orphan' => true]]));
    }

    public function testOnlySaberesAndCriteriosAreAligned(): void
    {
        $this->assertTrue($this->terms()->isAligned('lrmi:teaches'));
        $this->assertFalse($this->terms()->isAligned('schema:about'));
        $this->assertSame('Saberes básicos', $this->terms()->label('lrmi:teaches'));
        $this->assertNull($this->terms()->label('ex:skills'));
    }
}
