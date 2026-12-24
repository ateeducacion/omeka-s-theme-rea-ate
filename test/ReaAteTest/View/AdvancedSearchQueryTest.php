<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Response;

/**
 * The advanced search form (view/omeka/site/item/search.phtml) reads the query of any
 * visitor. Regression: a parameter of an unexpected shape gave a 500 error.
 */
class AdvancedSearchQueryTest extends TestCase
{
    private function form(array $query): string
    {
        $params = new class($query) {
            public function __construct(private array $query)
            {
            }
            public function fromQuery(): array
            {
                return $this->query;
            }
        };
        // Nothing in the catalogue: every search is empty and every lookup misses.
        $api = new class {
            public function search(): Response
            {
                return new Response([]);
            }
            public function searchOne(): self
            {
                return $this;
            }
            public function getContent(): ?object
            {
                return null;
            }
        };
        return (new Renderer(['params' => static fn () => $params, 'api' => static fn () => $api]))
            ->render('omeka/site/item/search');
    }

    public static function malformedQueries(): array
    {
        return [
            'text sent as a list' => [['search' => ['x'], 'sort_by' => ['x'], 'sort_order' => ['x']]],
            'durations sent as lists' => [['dur_min' => ['1'], 'dur_max' => ['2']]],
            'lists sent as text' => [['item_set_id' => '5', 'resource_class_id' => '3']],
            'nested lists' => [['item_set_id' => [['5']], 'resource_class_id' => [['3']]]],
            'rows sent as text' => [['property' => 'x', 'filter' => 'x']],
            'rows of text' => [['property' => ['x'], 'filter' => ['x']]],
            'fields sent as lists' => [[
                'property' => [['property' => ['1'], 'text' => [['x']]]],
                'filter' => [['field' => ['x'], 'val' => [['x']]]],
            ]],
        ];
    }

    #[DataProvider('malformedQueries')]
    public function testAMalformedQueryStillShowsTheForm(array $query): void
    {
        $this->assertStringContainsString('id="edu-search"', $this->form($query));
    }

    public function testKeepsAndEscapesTheSearchText(): void
    {
        $this->assertStringContainsString('value="&quot;&gt;agua"', $this->form(['search' => '">agua']));
    }
}
