<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\ValueLabel;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Value;

class ValueLabelTest extends TestCase
{
    private ValueLabel $helper;

    protected function setUp(): void
    {
        $this->helper = new ValueLabel();
    }

    public function testLabelsEveryKindOfValue(): void
    {
        $this->assertSame('', ($this->helper)(null));
        $this->assertSame('1º ESO', ($this->helper)(new Value('1º ESO')));
        $this->assertSame('Matemáticas', ($this->helper)(new Value(new Item(7, 'Matemáticas', []))));
    }

    public function testUriUsesItsLabelAndFallsBackToTheAddress(): void
    {
        $uri = 'https://example.org/materia/1';
        $this->assertSame('Matemáticas', ($this->helper)(new Value('Matemáticas', $uri)));
        $this->assertSame($uri, ($this->helper)(new Value('', $uri)));
    }

    public function testFirstFollowsTheOrderOfTheTerms(): void
    {
        $item = new Item(1, 'REA', ['dcterms:subject' => ['b'], 'schema:about' => ['a']]);
        $terms = ['lrmi:educationalAlignment', 'schema:about', 'dcterms:subject'];
        $this->assertSame('a', (string) $this->helper->first($item, $terms));
        $this->assertNull($this->helper->first($item, ['dcterms:title']));
    }
}
