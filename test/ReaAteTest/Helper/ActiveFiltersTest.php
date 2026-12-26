<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;

class ActiveFiltersTest extends TestCase
{
    private function active(array $query): array
    {
        $api = new class {
            private ?object $found = null;
            public function read(string $resource, int $id): self
            {
                $properties = [
                    10 => ['lrmi:educationalLevel', 'Educational Level'],
                    11 => ['lrmi:timeRequired', 'Time Required'],
                    12 => ['dcterms:creator', 'Creator'],
                ];
                if ($resource === 'properties' && isset($properties[$id])) {
                    $this->found = $this->named(...$properties[$id]);
                } elseif ($resource === 'resource_classes') {
                    $this->found = $this->named('lrmi:LearningResource', 'Learning Resource');
                } elseif ($id < 100) {
                    $this->found = new Item($id, 'Título ' . $id, []);
                } else {
                    throw new \RuntimeException('Not found');
                }
                return $this;
            }
            public function searchOne(string $resource, array $query): self
            {
                return $this->read('properties', $query['term'] === 'dcterms:creator' ? 12 : 10);
            }
            public function getContent(): ?object
            {
                return $this->found;
            }
            private function named(string $term, string $label): object
            {
                return new class ($term, $label) {
                    public function __construct(private string $term, private string $label)
                    {
                    }
                    public function term(): string
                    {
                        return $this->term;
                    }
                    public function label(): string
                    {
                        return $this->label;
                    }
                };
            }
        };
        return (new Renderer(['api' => static fn () => $api]))->plugin('ActiveFilters')($query, '/item');
    }

    public function testACourseIsNamedAndEachValueIsRemovedAlone(): void
    {
        $active = $this->active([
            'property' => [['property' => '10', 'type' => 'res', 'text' => ['1', '2']]],
            'fulltext_search' => 'agua',
            'resource_class_id' => ['5'],
            'page' => '3',
            'sort_by' => 'title',
        ]);

        $this->assertSame(['Texto', 'Nivel educativo', 'Nivel educativo'], array_column($active['filters'], 'label'));
        $this->assertSame(['agua', 'Título 1', 'Título 2'], array_column($active['filters'], 'value'));
        parse_str((string) parse_url($active['filters'][1]['url'], PHP_URL_QUERY), $left);
        $this->assertSame(['2'], $left['property'][0]['text']);
        $this->assertSame('agua', $left['fulltext_search']);
        $this->assertArrayNotHasKey('page', $left);
        $this->assertSame([], $active['rest']);
        $this->assertSame('/item?sort_by=title', $active['clearUrl']);
    }

    public function testTheLastValueTakesItsRowAway(): void
    {
        $active = $this->active(['filter' => [['field' => 'dcterms:creator', 'type' => 'in', 'val' => ['Ana']]]]);

        $this->assertSame([['label' => 'Creator', 'value' => 'Ana', 'url' => '/item']], $active['filters']);
    }

    public function testADurationIsARange(): void
    {
        $active = $this->active([
            'dur_min' => '20',
            'dur_max' => '',
            'property' => [['property' => '11', 'type' => 'list', 'text' => ['20', '30']]],
        ]);

        $this->assertSame([['label' => 'Duración', 'value' => 'desde 20 min', 'url' => '/item']], $active['filters']);
        $this->assertSame([], $active['rest']);
    }

    public function testWhatItDoesNotKnowIsLeftToOmeka(): void
    {
        $rows = [['property' => '12', 'type' => 'nex']];

        $this->assertSame(
            ['property' => $rows, 'owner_id' => '4'],
            $this->active(['property' => $rows, 'owner_id' => '4'])['rest']
        );
    }

    public function testAnExcludedValueIsNotShownAsAskedFor(): void
    {
        $rows = [['join' => 'not', 'field' => 'dcterms:creator', 'type' => 'in', 'val' => ['Ana']]];
        $active = $this->active(['filter' => $rows]);

        $this->assertSame([], $active['filters']);
        $this->assertSame(['filter' => $rows], $active['rest']);
    }

    public function testAMalformedQueryDoesNotFail(): void
    {
        foreach ([
            ['property' => 'x', 'filter' => ['x']],
            ['property' => [['property' => ['1'], 'type' => ['x'], 'text' => [['x']]]]],
            ['search' => ['x'], 'item_set_id' => [['5']], 'dur_min' => ['1']],
        ] as $query) {
            $this->assertSame([], $this->active($query)['filters']);
        }
        $this->assertSame('999', $this->active(['item_set_id' => '999'])['filters'][0]['value']);
    }

    /** The search page receives a range of minutes as its values, without the two ends. */
    public function testSaysARangeOfMinutesThatArrivesAsAList(): void
    {
        $active = $this->active([
            'q' => 'agua',
            'facet' => ['x' => ['y']],
            'filter' => [['field' => '11', 'type' => 'list', 'val' => ['20', '100', '45']]],
        ]);

        $this->assertSame([], $active['rest']);
        $this->assertSame('de 20 a 100 min', $active['filters'][1]['value']);
        $this->assertSame('/item?q=agua&facet%5Bx%5D%5B0%5D=y', $active['filters'][1]['url']);
    }

    public function testSaysThatNoResourceLastsThatLong(): void
    {
        $active = $this->active(['filter' => [['field' => '11', 'type' => 'list', 'val' => ['__no_match__']]]]);

        $this->assertSame('ningún recurso en ese intervalo', $active['filters'][0]['value']);
        $this->assertSame('/item', $active['filters'][0]['url']);
    }
}
