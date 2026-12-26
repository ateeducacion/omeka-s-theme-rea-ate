<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\Catalogue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class CatalogueTest extends TestCase
{
    private function catalogue(string $setting, array $enabled = ['3']): Catalogue
    {
        $api = new class {
            private ?object $found = null;
            public function read(string $resource, array $data): self
            {
                $known = ['search_configs' => ['rea'], 'site_pages' => ['recursos', 'ayuda']];
                if (!in_array($data['slug'], $known[$resource] ?? [], true)) {
                    throw new \RuntimeException('Not found');
                }
                $this->found = new class ($data['slug']) {
                    public function __construct(private string $slug)
                    {
                    }
                    public function id(): int
                    {
                        return 3;
                    }
                    public function blocks(): array
                    {
                        return [$this];
                    }
                    public function layout(): string
                    {
                        return $this->slug === 'recursos' ? 'searchingForm' : 'html';
                    }
                };
                return $this;
            }
            public function getContent(): ?object
            {
                return $this->found;
            }
        };
        $site = new class {
            public function id(): int
            {
                return 1;
            }
            public function siteUrl(): string
            {
                return '/s/demo';
            }
        };
        $view = new Renderer([
            'api' => static fn () => $api,
            'currentSite' => static fn () => $site,
            'siteSetting' => static fn (string $id, $default = null)
                => $id === 'advancedsearch_configs' ? $enabled : $default,
        ], ['catalogue_page' => $setting]);

        return $view->plugin('Catalogue')();
    }

    public function testNamesAPageOnlyWhenTheSiteHasIt(): void
    {
        $this->assertSame('/s/demo/rea', $this->catalogue('rea')->path());
        $this->assertSame('/s/demo/rea', $this->catalogue(' /rea/ ')->path());
        $this->assertSame('/s/demo/page/recursos', $this->catalogue('page/recursos')->path());

        $this->assertNull($this->catalogue('')->path());
        $this->assertNull($this->catalogue('otra')->path());
        // It would send /item to itself, or to a page without results.
        $this->assertNull($this->catalogue('item')->path());
        $this->assertNull($this->catalogue('page/ayuda')->path());
        $this->assertNull($this->catalogue('rea', ['1'])->path(), 'a search page of another site');
    }

    public function testLeadsToItWithTheSameSearch(): void
    {
        $query = ['fulltext_search' => 'agua'];
        $this->assertSame('/s/demo/rea?q=agua', $this->catalogue('rea')->url($query));
        $this->assertSame('/s/demo/item?fulltext_search=agua', $this->catalogue('')->url($query));
        $this->assertSame('/s/demo/item?owner_id=5', $this->catalogue('rea')->url(['owner_id' => '5']));
        $this->assertNull($this->catalogue('')->urlFor($query));
    }

    #[DataProvider('queries')]
    public function testSaysTheQueryInTheWordsOfTheOtherSearch(array $query, ?array $expected): void
    {
        $this->assertEquals($expected, Catalogue::translate(
            $query,
            static fn (int $id): ?string => [11 => 'lrmi:timeRequired', 12 => 'lrmi:educationalLevel'][$id] ?? null
        ));
    }

    public static function queries(): array
    {
        $row = ['property' => 'dcterms:relation', 'type' => 'res', 'text' => '7'];
        $filter = ['field' => 'dcterms:relation', 'type' => 'res', 'val' => '7'];

        return [
            'nothing' => [[], []],
            'how it is shown' => [['page' => '2', 'per_page' => '50', 'view' => 'list', 'search' => ''], []],
            'text of the advanced form' => [['search' => 'agua'], ['q' => 'agua']],
            'two texts' => [['search' => 'agua', 'fulltext_search' => 'mar'], null],
            'a text that is a list' => [['search' => ['agua']], null],
            'a linked item' => [['property' => [$row]], ['filter' => [$filter]]],
            'one of several' => [
                ['property' => [['joiner' => 'or'] + $row, ['joiner' => 'or', 'text' => ['8', '']] + $row]],
                ['filter' => [$filter, ['val' => ['8'], 'join' => 'or'] + $filter]],
            ],
            'any value' => [
                ['property' => [['property' => 'cur:etapa', 'type' => 'ex']]],
                ['filter' => [['field' => 'cur:etapa', 'type' => 'ex', 'val' => '1']]],
            ],
            'an empty row of the form' => [['property' => [['text' => ''] + $row]], []],
            'a type it does not know' => [['property' => [['type' => 'lex'] + $row]], null],
            'a row with more conditions' => [['property' => [$row + ['datatype' => 'uri']]], null],
            'a filter without equivalent' => [['fulltext_search' => 'agua', 'has_media' => '1'], null],
            'collection, facets and order' => [
                ['item_set_id' => ['4'], 'facet' => ['a' => ['b']], 'sort_by' => 'created', 'sort_order' => 'desc'],
                ['item_set_id' => ['4'], 'facet' => ['a' => ['b']], 'sort' => 'id desc'],
            ],
            'the order that Omeka adds' => [
                ['sort_by' => 'created', 'sort_by_default' => '', 'sort_order' => 'desc', 'sort_order_default' => ''],
                [],
            ],
            'the order that the visitor asks for' => [
                ['sort_by' => 'title', 'sort_by_default' => null, 'sort_order' => 'asc'],
                ['sort' => 'dcterms:title asc'],
            ],
            'the id of a property, as the advanced form sends it' => [
                ['filter' => [['join' => 'and', 'field' => '12', 'type' => 'in', 'val' => ['Infantil']]]],
                ['filter' => [['field' => 'lrmi:educationalLevel', 'type' => 'in', 'val' => ['Infantil']]]],
            ],
            'the id of no property' => [['property' => [['property' => '99', 'type' => 'res', 'text' => '7']]], null],
            'any property' => [['property' => [['property' => '', 'type' => 'in', 'text' => 'mar']]], null],
            'any field' => [['filter' => [['type' => 'in', 'val' => 'mar']]], null],
            'leaving out in the first row' => [['property' => [['joiner' => 'not'] + $row]], null],
            'leaving out in the first row with a value' => [
                ['property' => [['joiner' => 'not', 'text' => ''] + $row, ['joiner' => 'not'] + $row]],
                null,
            ],
            'leaving out after another row' => [
                ['property' => [$row, ['joiner' => 'not'] + $row]],
                ['filter' => [$filter, ['join' => 'not'] + $filter]],
            ],
            'leaving out in the first filter' => [['filter' => [['join' => 'not'] + $filter]], null],
            'alternatives in one of the two groups' => [
                ['property' => [$row, ['joiner' => 'or'] + $row], 'filter' => [$filter]],
                null,
            ],
            'rows and filters together' => [
                ['property' => [$row], 'filter' => [3 => ['field' => 'x', 'type' => 'in', 'val' => 'y']]],
                ['filter' => [$filter, ['field' => 'x', 'type' => 'in', 'val' => 'y']]],
            ],
            'duration' => [
                ['dur_min' => '20', 'property' => [['property' => '11', 'type' => 'list', 'text' => ['20', '30']]]],
                ['filter' => [['field' => 'lrmi:timeRequired', 'type' => 'list', 'val' => ['20', '30']]]],
            ],
        ];
    }
}
