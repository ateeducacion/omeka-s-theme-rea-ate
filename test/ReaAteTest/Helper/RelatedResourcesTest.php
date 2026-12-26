<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Response;

class RelatedResourcesTest extends TestCase
{
    private function api(array $answers): object
    {
        return new class ($answers) {
            public array $queries = [];
            public function __construct(private array $answers)
            {
            }
            public function search(string $resource, array $query): Response
            {
                $this->queries[] = $query;
                return new Response(array_map(
                    static fn (int $id): Item => new Item($id, 'R' . $id, []),
                    array_shift($this->answers) ?? []
                ));
            }
        };
    }

    private function ids(object $api, array $values, bool $advancedSearch = true): array
    {
        $plugins = ['api' => static fn () => $api]
            + ($advancedSearch ? ['getSearchConfig' => static fn () => null] : []);
        $related = (new Renderer($plugins))
            ->plugin('RelatedResources')(new Item(1, 'R1', $values), 3);

        return array_map(static fn (Item $item): int => $item->id(), $related);
    }

    public function testTheClosestComeFirstWithoutRepeating(): void
    {
        $api = $this->api([[1, 2], [2, 3, 1, 4], [5, 6]]);

        $this->assertSame([2, 3, 4, 5], $this->ids($api, [
            'lrmi:educationalAlignment' => [new Item(20, 'Matemáticas', [])],
            'lrmi:educationalLevel' => [new Item(21, '3º ESO', [])],
            'dcterms:relation' => [new Item(22, 'Ciencias', [])],
        ]));
        $this->assertSame([3, 3, 3], array_column($api->queries, 'site_id'));
        $this->assertCount(2, $api->queries[0]['property']);
    }

    public function testOmekaAloneGetsOneTextPerRow(): void
    {
        // Its property search trims the text: a list there is a 500 error in every resource page.
        $subjects = ['lrmi:educationalAlignment' => [new Item(20, 'Matemáticas', []), new Item(21, 'Lengua', [])]];
        $alone = $this->api([[2]]);
        $module = $this->api([[2]]);

        $this->assertSame([2], $this->ids($alone, $subjects, false));
        $this->assertSame('20', $alone->queries[0]['property'][0]['text']);
        $this->ids($module, $subjects);
        $this->assertSame([20, 21], $module->queries[0]['property'][0]['text']);
    }

    public function testAResourceWithoutLinksAsksNothing(): void
    {
        $api = $this->api([]);

        $this->assertSame([], $this->ids($api, ['lrmi:educationalLevel' => ['3º ESO']]));
        $this->assertSame([], $api->queries);
    }
}
