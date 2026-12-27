<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

/** Title, count and order of the catalogue with facets (view/search/). */
class SearchHeadingTest extends TestCase
{
    /** @var array[] Variables that each partial received, by name. */
    private array $partials = [];

    private function params(array $query): object
    {
        return new class ($query) {
            public function __construct(private array $query)
            {
            }
            public function fromQuery(): array
            {
                return $this->query;
            }
            public function fromRoute(): ?string
            {
                return null;
            }
        };
    }

    private function search(string $text, int $total, bool $filtered = false, array $results = []): string
    {
        $query = new class ($text, $filtered) {
            public function __construct(private string $text, private bool $filtered)
            {
            }
            public function getQuery(): string
            {
                return $this->text;
            }
            public function isSearchQuery(): bool
            {
                return $this->text !== '' || $this->filtered;
            }
        };
        $response = new class ($total) {
            public function __construct(private int $total)
            {
            }
            public function getTotalResults(): int
            {
                return $this->total;
            }
            public function getResourceTotalResults(): array
            {
                return [];
            }
        };
        $config = new class ($results) {
            public function __construct(private array $results)
            {
            }
            public function setting(): array
            {
                return $this->results;
            }
            public function subSetting(string $name, string $key)
            {
                return $this->results[$key] ?? null;
            }
        };
        $site = new class {
            public function slug(): string
            {
                return 'demo';
            }
        };
        $vars = [
            'site' => $site,
            'searchConfig' => $config,
            'itemSet' => null,
            'query' => $query,
            'response' => $response,
            'skipFormAction' => true,
        ];
        $this->partials = [];

        return (new Renderer([
            'vars' => static fn () => new \ArrayObject($vars),
            'params' => fn () => $this->params([]),
            'partial' => function (string $name, array $vars = []): string {
                $this->partials[$name] = $vars;
                return '';
            },
        ]))->render('search/search', $vars);
    }

    private function title(string $html): string
    {
        $this->assertSame(1, preg_match_all('~<h1 class="search-heading__title">(.*?)</h1>~', $html, $found));

        return $found[1][0];
    }

    public function testTheCatalogueHasAVisibleTitleAndItsCount(): void
    {
        $html = $this->search('', 74);

        $this->assertSame('Recursos educativos', $this->title($html));
        $this->assertStringContainsString('<strong>74</strong> recursos', $html);
        $this->assertStringContainsString('<strong>1</strong> recurso<', $this->search('', 1));
    }

    public function testTheTitleSaysWhatWasSearched(): void
    {
        $this->assertSame('Resultados para «&lt;b&gt;50 %s»', $this->title($this->search('<b>50 %s', 2)));
        $this->assertSame('Search results', $this->title($this->search('', 2, true)));

        $html = $this->search('volcanes', 0);
        $this->assertSame('Sin resultados para «volcanes»', $this->title($html));
        $this->assertStringNotContainsString('search-heading__count', $html);
    }

    public function testKeepsTheTitleOfTheConfiguration(): void
    {
        $this->assertSame('Catálogo', $this->title($this->search('', 3, false, ['label_default' => 'Catálogo'])));
        // The default of the module is not a title.
        $this->assertSame('Recursos educativos', $this->title($this->search('', 3, false, ['label_default' => 'Search'])));
    }

    public function testTheModuleDoesNotCountAgainAboveTheList(): void
    {
        $this->search('', 3, false, ['total_results' => 'both', 'sort' => 'header', 'paginator' => 'footer']);

        $header = $this->partials['search/results-header-footer'];
        $this->assertSame('footer', $header['resultPart']);
        $this->assertArrayNotHasKey('displayParts', $header);

        $this->search('', 3, false, ['total_results' => 'header', 'sort' => 'header']);
        $this->assertSame(['sort' => 'header'], $this->partials['search/results-header-footer']['displayParts']);
    }

    private function sort(array $options, array $query = [], ?string $label = null): string
    {
        $select = new class ($options, $label) {
            public function __construct(private array $options, private ?string $label)
            {
            }
            public function getValueOptions(): array
            {
                return $this->options;
            }
            public function getLabel(): ?string
            {
                return $this->label;
            }
        };

        return (new Renderer([
            'params' => fn () => $this->params($query),
            'formSelect' => static fn (): string => '<select name="sort"></select>',
        ]))->render('search/sort-selector', ['select' => $select, 'params' => ['as_url' => true]]);
    }

    public function testWithoutOrdersToChooseThereIsNoSelector(): void
    {
        $this->assertSame('', trim($this->sort([])));
        $this->assertSame('', trim($this->sort(['id desc' => []])));
    }

    public function testTheSelectorHasANameAndWorksWithoutJavaScript(): void
    {
        $html = $this->sort(['id desc' => [], 'title asc' => []], [
            'q' => 'a&b="x"',
            'facet' => ['lrmi:educationalLevel' => ['5.º']],
            'sort' => 'title asc',
            'page' => '3',
        ]);

        $this->assertStringContainsString('as-url', $html);
        $this->assertMatchesRegularExpression('~<label>\s*<span[^>]*>Sort by</span>\s*<select~', $html);
        $this->assertStringContainsString('name="q" value="a&amp;b=&quot;x&quot;"', $html);
        $this->assertStringContainsString('name="facet[lrmi:educationalLevel][0]" value="5.º"', $html);
        $this->assertSame(1, substr_count($html, 'name="sort"'));
        $this->assertStringNotContainsString('name="page"', $html);
        $this->assertStringContainsString('<noscript><button type="submit"', $html);
        $this->assertStringContainsString('>Orden<', $this->sort(['a' => [], 'b' => []], [], 'Orden'));
    }
}
