<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Value;

class ResourceCreditsTest extends TestCase
{
    private function credits(array $values, string $title = 'Volcanes'): ?array
    {
        return (new Renderer())->plugin('ResourceCredits')(new CatalogueItem(5, $title, $values));
    }

    public function testEveryAuthorIsNamedAndCited(): void
    {
        $credits = $this->credits([
            'dcterms:creator' => ['Ana', new Item(9, 'CEIP Plajares', []), 'Ana', ' '],
            'dcterms:rightsHolder' => ['Consejería'],
            'dcterms:license' => [new Value('CC BY', 'http://creativecommons.org/licenses/by/4.0')],
        ]);

        $this->assertSame(['Ana', 'CEIP Plajares'], $credits['authors']);
        $this->assertSame(['Consejería'], $credits['holders']);
        $this->assertSame(
            '«Volcanes». Ana, CEIP Plajares. '
                . 'Licence: CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/). /item/5',
            $credits['citation']
        );
    }

    public function testACitationLeavesOutWhatTheResourceDoesNotRecord(): void
    {
        $this->assertSame('«Volcanes». ATE. /item/5', $this->credits(['dcterms:rightsHolder' => ['ATE.']])['citation']);
        $this->assertNull($this->credits(['dcterms:license' => [new Value('x', 'https://example.org/l')]]));
    }

    public function testTheCardEscapesNamesAndDoesNotRepeatThem(): void
    {
        $html = (new Renderer())->render('common/item-credits', ['credits' => [
            'authors' => ['<b>Ana</b>'], 'holders' => ['<b>Ana</b>'], 'publishers' => [], 'citation' => '"cita"',
        ]]);

        $this->assertSame(1, substr_count($html, '&lt;b&gt;Ana&lt;/b&gt;'));
        $this->assertStringNotContainsString('Rights holder', $html);
        $this->assertStringContainsString('data-copy-text="&quot;cita&quot;"', $html);
    }
}
