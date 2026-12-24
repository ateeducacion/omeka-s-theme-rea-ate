<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\QueryParam;
use PHPUnit\Framework\TestCase;

class QueryParamTest extends TestCase
{
    private QueryParam $helper;

    protected function setUp(): void
    {
        $this->helper = new QueryParam();
    }

    public function testTextKeepsAScalarAndRejectsAList(): void
    {
        $this->assertSame('agua', $this->helper->text(['search' => 'agua'], 'search'));
        $this->assertSame('5', $this->helper->text(['n' => 5], 'n'));
        $this->assertSame('', $this->helper->text(['search' => ['x']], 'search'));
        $this->assertSame('desc', $this->helper->text(['sort_order' => ['x']], 'sort_order', 'desc'));
        $this->assertSame('desc', $this->helper->text(null, 'sort_order', 'desc'));
    }

    public function testItemsAcceptsOneValueOrAList(): void
    {
        $this->assertSame(['12'], $this->helper->items(['id' => '12'], 'id'));
        $this->assertSame(['1', '2'], $this->helper->items(['id' => ['1', '', ['nested'], '2']], 'id'));
        $this->assertSame([], $this->helper->items(['id' => ''], 'id'));
        $this->assertSame([], $this->helper->items(null, 'id'));
    }

    public function testRowsDropsWhatIsNotARow(): void
    {
        $row = ['property' => '1', 'text' => ['a', 'b']];
        $this->assertSame([$row], $this->helper->rows(['property' => ['x', 3 => $row]], 'property'));
        $this->assertSame([], $this->helper->rows(['property' => 'x'], 'property'));
        $this->assertSame([], $this->helper->rows([], 'property'));
    }

    public function testFlatRowsReducesEveryFieldToText(): void
    {
        $row = ['property' => ['1'], 'type' => 'eq', 'text' => [['deep'], 'a', 'b'], 'joiner' => []];
        $this->assertSame(
            [['property' => '1', 'type' => 'eq', 'text' => 'a', 'joiner' => '']],
            $this->helper->flatRows(['property' => [$row]], 'property')
        );
    }
}
