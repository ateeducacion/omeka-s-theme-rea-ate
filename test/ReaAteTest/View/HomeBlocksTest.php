<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;

/** Block templates of the home page (view/common/block-template). */
class HomeBlocksTest extends TestCase
{
    private function render(string $template, string $html, array $items = []): string
    {
        $block = new class($html) {
            /** @var string */
            private $html;
            public function __construct(string $html)
            {
                $this->html = $html;
            }
            public function dataValue(string $key): ?string
            {
                return $key === 'html' ? $this->html : null;
            }
        };
        // The queries that count come with a limit of 0; the rest bring courses or themes.
        $api = new class($items) {
            /** @var array */
            private $items;
            public function __construct(array $items)
            {
                $this->items = $items;
            }
            public function search(string $resource, array $query): object
            {
                return new class($this->items, $query) {
                    /** @var array */
                    private $items;
                    /** @var array */
                    private $query;
                    public function __construct(array $items, array $query)
                    {
                        $this->items = $items;
                        $this->query = $query;
                    }
                    public function getContent(): array
                    {
                        return $this->items;
                    }
                    public function getTotalResults(): int
                    {
                        return ($this->query['property'][0]['text'] ?? 0) === 8 ? 0 : 3;
                    }
                };
            }
        };

        return (new Renderer([
            'params' => $this->params(),
            'api' => static fn () => $api,
            'currentSite' => static fn () => new class {
                public function id(): int
                {
                    return 1;
                }
            },
        ]))->render('common/block-template/' . $template, ['block' => $block]);
    }

    private function params(): callable
    {
        return static fn (): object => new class {
            public function fromQuery(): array
            {
                return [];
            }
        };
    }

    /** Every template that the page editor offers has its file: a missing one is an error page. */
    public function testDeclaredTemplatesExist(): void
    {
        $root = dirname(__DIR__, 3);
        preg_match_all(
            '~^((?:page|block)_templates\.\S+)\s*=~m',
            (string) file_get_contents($root . '/config/theme.ini'),
            $matches
        );
        $declared = $matches[1];

        $this->assertCount(6, $declared);
        foreach ($declared as $key) {
            $folder = strpos($key, 'page_') === 0 ? 'page-template' : 'block-template';
            $name = substr($key, strrpos($key, '.') + 1);
            $this->assertFileExists("$root/view/common/$folder/$name.phtml");
        }
    }

    public function testHeroHasOneTitleAndASearchForm(): void
    {
        $html = $this->render('home-hero', '<h2>Título</h2><p>Texto</p><ul><li><a href="/item">A &amp; B</a></li></ul>');

        $this->assertSame(1, substr_count($html, '<h1>'));
        $this->assertStringContainsString('id="home-search-form"', $html);
        $this->assertStringContainsString('placeholder=', $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }

    public function testOnlyCoursesWithResourcesAreLinks(): void
    {
        $stage = new Item(1, 'Educación Primaria', ['skos:notation' => ['PRI']]);
        $html = $this->render('home-courses', '<h2>Cursos</h2>', [
            new Item(7, '1º Primaria', ['skos:notation' => ['P01'], 'cur:etapa' => [$stage]]),
            new Item(8, '2º Primaria', ['skos:notation' => ['P02'], 'cur:etapa' => [$stage]]),
        ]);

        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringContainsString('1º Primaria, 3 recursos', $html);
        $this->assertStringContainsString('2º Primaria, 0 recursos', $html);
    }

    public function testThemesWithoutResourcesAreLeftOut(): void
    {
        $html = $this->render('home-themes', '<h2>Temáticas</h2>', [new Item(7, 'Aves <del>', []), new Item(8, 'Vacía', [])]);

        $this->assertStringContainsString('Aves &lt;del&gt;', $html);
        $this->assertStringNotContainsString('Vacía', $html);
    }

    /** Without a curriculum or themes there is no heading over nothing. */
    public function testBlocksWithNothingToShowPrintNothing(): void
    {
        foreach (['home-courses', 'home-themes'] as $template) {
            $this->assertSame('', trim($this->render($template, '<h2>Título</h2>')));
        }
        $this->assertSame('', trim($this->render('home-note', '<p>&nbsp;</p>')));
    }

    /** The header keeps its form as it was: only the icon in the button. */
    public function testTheHeaderFormDoesNotChange(): void
    {
        $html = (new Renderer(['params' => $this->params()]))->render('common/search-form');

        $this->assertStringContainsString('o-icon-search', $html);
        $this->assertStringNotContainsString('placeholder', $html);
        $this->assertStringNotContainsString('class=""', $html);
    }
}
