<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

/** Order of the lists (view/common/sort-selector.phtml). */
class SortSelectorTest extends TestCase
{
    public function testTheNamesOfTheOrdersAreTranslated(): void
    {
        $renderer = new Renderer([
            'translate' => static fn ($text): string => ['Relevance' => 'Relevancia', 'Sort by' => 'Ordenar "por"']
                [$text] ?? (string) $text,
            'queryToHiddenInputs' => static fn (): string => '',
        ]);
        $html = $renderer->render('common/sort-selector', [
            'sortConfig' => ['' => 'Relevance', 'title' => 'A < B'],
            'sortByQuery' => 'title',
            'sortOrderQuery' => 'desc',
        ]);

        $this->assertStringContainsString('<option value="">Relevancia</option>', $html);
        $this->assertStringContainsString('<option value="title" selected>A &lt; B</option>', $html);
        $this->assertStringContainsString('<option value="desc" selected>', $html);
        $this->assertStringContainsString('aria-label="Ordenar &quot;por&quot;"', $html);
    }
}
