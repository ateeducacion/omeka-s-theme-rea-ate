<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\FacetGroups;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Response;

class FacetGroupsTest extends TestCase
{
    private const FACET = 'lrmi:educationalLevel';

    /** @var array[] */
    private $queries = [];

    /** @param array<string, Item[]|null> $byClass Items by class term; null makes the search fail. */
    private function helper(array $byClass, array $settings = []): FacetGroups
    {
        $search = function (array $query) use ($byClass): Response {
            $this->queries[] = $query;
            $class = $query['resource_class_term'];
            $items = array_key_exists($class, $byClass) ? $byClass[$class] : [];
            if ($items === null) {
                throw new \RuntimeException('Bad request');
            }
            $condition = $query['property'][0] ?? null;
            if ($condition && $condition['type'] === 'res') {
                $items = array_filter($items, static function (Item $item) use ($condition): bool {
                    $value = $item->value($condition['property']);
                    return $value && $value->valueResource()
                        && (string) $value->valueResource()->id() === $condition['text'];
                });
            }
            return new Response(array_values($items));
        };
        $api = new class($search) {
            public function __construct(private \Closure $search)
            {
            }
            public function search(string $resource, array $query): Response
            {
                return ($this->search)($query);
            }
        };

        return (new FacetGroups())->setView(new Renderer(
            ['api' => static fn () => $api],
            $settings + ['advancedsearch_grouped_facets' => "# levels\n" . self::FACET]
        ));
    }

    /** @return array<string, Item[]> Stages with ids in the wrong order on purpose. */
    private function curriculum(): array
    {
        $bac = new Item(1, 'Bachillerato', ['skos:notation' => ['BAC']]);
        $eso = new Item(2, 'ESO', ['skos:notation' => ['ESO']]);
        return [
            'cur:Etapa' => [$bac, $eso],
            'cur:Curso' => [
                new Item(11, '1º Bachillerato', ['cur:etapa' => [$bac]]),
                new Item(12, '3º ESO', ['cur:etapa' => [$eso]]),
                new Item(13, '4º ESO', ['cur:etapa' => [$eso]]),
            ],
        ];
    }

    private function values(string ...$titles): array
    {
        return array_map(static fn (string $title): array => ['value' => $title, 'active' => false], $titles);
    }

    public function testCoursesGroupByStageInCurriculumOrder(): void
    {
        $helper = $this->helper($this->curriculum());
        $values = $this->values('1º Bachillerato', '3º ESO', 'Adultos', '4º ESO');
        $values[3]['active'] = true;

        $maps = $helper->maps([self::FACET => $values, 'dcterms:type' => $this->values('3º ESO')]);
        $this->assertSame([self::FACET], array_keys($maps), 'only the configured facet');

        $parts = $helper->partition($values, $maps[self::FACET]);
        $this->assertSame(['ESO', 'Bachillerato'], array_column($parts['groups'], 'label'));
        $this->assertSame([true, false], array_column($parts['groups'], 'active'));
        $this->assertSame(['3º ESO', '4º ESO'], array_column($parts['groups'][0]['values'], 'value'));
        $this->assertSame(['Adultos'], array_column($parts['ungrouped'], 'value'));
    }

    public function testDefinedTermsGroupByTheirSetAndWinOverCourses(): void
    {
        $last = new Item(5, 'Sin posición', []);
        $second = new Item(6, 'Segundo', ['schema:position' => ['2']]);
        $first = new Item(7, 'Primero', ['schema:position' => ['1']]);
        $in = 'ex:inSet';
        $helper = $this->helper([
            'schema:DefinedTermSet' => [$last, $second, $first],
            'schema:DefinedTerm' => [
                new Item(21, 'a', [$in => [$last]]),
                new Item(22, 'b', [$in => [$second]]),
                new Item(23, '3º ESO', [$in => [$first]]),
            ],
        ] + $this->curriculum(), ['advancedsearch_termset_property' => " $in "]);

        $values = $this->values('a', 'b', '3º ESO');
        $parts = $helper->partition($values, $helper->maps([self::FACET => $values])[self::FACET]);

        $this->assertSame(['Primero', 'Segundo', 'Sin posición'], array_column($parts['groups'], 'label'));
        $this->assertSame([], $parts['ungrouped']);
    }

    public function testAFacetWithoutAnyGroupStaysFlat(): void
    {
        $helper = $this->helper($this->curriculum());
        $this->assertSame([], $helper->maps([self::FACET => $this->values('Adultos')]));
        $this->assertSame([], $helper->maps([]));
    }

    public function testNothingIsQueriedWhenNoFacetIsConfigured(): void
    {
        $helper = $this->helper($this->curriculum(), ['advancedsearch_grouped_facets' => '']);
        $this->assertSame([], $helper->maps([self::FACET => $this->values('3º ESO')]));
        $this->assertSame([], $this->queries);
    }

    public function testAFailedSearchLeavesTheFacetFlat(): void
    {
        $helper = $this->helper(['schema:DefinedTermSet' => null, 'cur:Etapa' => null]);
        $this->assertSame([], $helper->maps([self::FACET => $this->values('3º ESO')]));
    }
}
