<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class ReportProblemTest extends TestCase
{
    private function link(string $target): ?string
    {
        return (new Renderer([], ['report_problem_target' => $target]))
            ->plugin('ReportProblem')("Agua & sal\nBcc: x@example.org", 'https://example.org/item/5');
    }

    public function testAnEmailGetsTheResourceWritten(): void
    {
        $link = $this->link('rea@example.org');

        $this->assertStringStartsWith('mailto:rea@example.org?subject=Problema%20en%20el%20recurso', $link);
        $this->assertStringContainsString('Agua%20%26%20sal%0ABcc%3A', $link);
        $this->assertStringContainsString('&body=https%3A%2F%2Fexample.org%2Fitem%2F5', $link);
    }

    public function testAFormIsLinkedAndAnythingElseIsNot(): void
    {
        $this->assertSame('https://example.org/form', $this->link('https://example.org/form'));
        $this->assertNull($this->link(''));
        $this->assertNull($this->link('javascript:alert(1)'));
    }
}
