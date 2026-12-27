<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\HomeContent;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

/** What the home page blocks take from the HTML that the editors write. */
class HomeContentTest extends TestCase
{
    /** @var array[] Queries sent to the API. */
    private $queries = [];

    private function home(): HomeContent
    {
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
        $search = function (string $resource, array $query): object {
            $this->queries[] = [$resource, $query];
            $set = static fn (int $id): object => new class($id) {
                /** @var int */
                private $id;
                public function __construct(int $id)
                {
                    $this->id = $id;
                }
                public function id(): int
                {
                    return $this->id;
                }
            };
            // 1248 resources; of the three collections, the third one is empty.
            $total = ['' => 1248, 1 => 5, 2 => 1, 3 => 0][$query['item_set_id'] ?? ''];
            $content = $resource === 'item_sets' ? [$set(1), $set(2), $set(3)] : [];

            return new class($content, $total) {
                /** @var array */
                private $content;
                /** @var int */
                private $total;
                public function __construct(array $content, int $total)
                {
                    $this->content = $content;
                    $this->total = $total;
                }
                public function getContent(): array
                {
                    return $this->content;
                }
                public function getTotalResults(): int
                {
                    return $this->total;
                }
            };
        };
        $api = new class($search) {
            /** @var callable */
            private $search;
            public function __construct(callable $search)
            {
                $this->search = $search;
            }
            public function search(string $resource, array $query): object
            {
                return ($this->search)($resource, $query);
            }
        };

        return (new Renderer([
            'api' => static fn () => $api,
            'currentSite' => static fn () => $site,
        ]))->plugin('HomeContent')();
    }

    public function testHeroTakesTheTitleAndTheButtons(): void
    {
        $hero = $this->home()->hero(
            '<p>Rótulo</p><h2>Un <em>archipiélago</em></h2><p>Año</p>'
            . '<ul><li><a href="item-set">Temáticas</a></li>'
            . '<li><a href="https://example.org/a">Más</a></li></ul><p>&nbsp;</p>'
        );

        $this->assertSame('<p>Rótulo</p><h1>Un <em>archipiélago</em></h1><p>Año</p>', $this->decoded($hero['html']));
        $this->assertSame([
            ['text' => 'Temáticas', 'url' => '/s/demo/item-set'],
            ['text' => 'Más', 'url' => 'https://example.org/a'],
        ], $hero['buttons']);
    }

    /** A list that is not of links is text, and only the first heading is the title. */
    public function testHeroKeepsWhatIsNotAButton(): void
    {
        $hero = $this->home()->hero('<h1>A</h1><h2>B</h2><ul><li>uno</li></ul>');

        $this->assertSame('<h1>A</h1><h2>B</h2><ul><li>uno</li></ul>', $hero['html']);
        $this->assertSame([], $hero['buttons']);
    }

    public function testCardsStartAtEachLevelThreeHeading(): void
    {
        $content = $this->home()->cards(
            '<h2>Perfiles</h2><h3>Profesorado</h3><p>Guías <a href="item">y más</a>.</p>'
            . '<p><a href="item?q=a&amp;b=c">Ver</a></p>'
            . '<h3>Sin enlace</h3><p>Texto</p>'
        );

        $this->assertSame('<h2>Perfiles</h2>', $content['html']);
        $this->assertSame([
            // No link inside the card, which is one itself.
            [
                'title' => 'Profesorado',
                'html' => '<p>Guías y más.</p>',
                'text' => 'Ver',
                'url' => '/s/demo/item?q=a&b=c',
            ],
            ['title' => 'Sin enlace', 'html' => '<p>Texto</p>', 'text' => '', 'url' => ''],
        ], array_map(function (array $card): array {
            $card['html'] = $this->decoded($card['html']);
            return $card;
        }, $content['cards']));
    }

    public function testStatsCountWhatThereIsNow(): void
    {
        $stats = $this->home()->stats(
            '<ul><li><strong>[recursos]</strong> recursos</li><li><strong>[Colecciones]</strong> colecciones</li>'
            . '<li><strong>LOMLOE</strong> currículo</li><li>&nbsp;</li></ul>'
        );

        $this->assertSame([
            ['number' => '1.248', 'label' => 'recursos'],
            ['number' => '2', 'label' => 'colecciones'],
            ['number' => 'LOMLOE', 'label' => 'currículo'],
        ], $stats);
        foreach ($this->queries as [, $query]) {
            $this->assertTrue($query['is_public']);
            $this->assertSame(1, $query['site_id']);
        }
    }

    /** The database is only asked for the figures that the page shows. */
    public function testFixedStatsAskNothing(): void
    {
        $this->home()->stats('<ul><li><strong>12</strong> cursos</li></ul>');

        $this->assertSame([], $this->queries);
    }

    public function testUnsafeLinksAreDropped(): void
    {
        $home = $this->home();

        foreach (['javascript:alert(1)', '//evil.example', '/\\evil.example', ''] as $url) {
            $this->assertNull($home->url($url), $url);
        }
        $hero = $home->hero('<p><a href="javascript:alert(1)">x</a></p>'
            . '<ul><li><a href="//evil.example">y</a></li></ul>');
        $this->assertStringNotContainsString('<a', $hero['html']);
        $this->assertSame([], $hero['buttons']);
    }

    public function testEmptyBlocks(): void
    {
        $home = $this->home();

        $this->assertSame(['html' => '', 'buttons' => []], $home->hero(''));
        $this->assertSame(['html' => '', 'cards' => []], $home->cards('<p>&nbsp;</p>'));
        $this->assertSame([], $home->stats('<p>Sin lista</p>'));
    }

    private function decoded(string $html): string
    {
        return html_entity_decode($html, ENT_NOQUOTES, 'UTF-8');
    }
}
