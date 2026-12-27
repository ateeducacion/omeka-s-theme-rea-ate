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

    public function testHeroTakesTheTitleAndTheLinks(): void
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
        ], $hero['links']);
    }

    /** A list that is not of links is text, and only the first heading is the title. */
    public function testHeroKeepsAListWithoutLinks(): void
    {
        $hero = $this->home()->hero('<h1>A</h1><h2>B</h2><ul><li>uno</li></ul>');

        $this->assertSame('<h1>A</h1><h2>B</h2><ul><li>uno</li></ul>', $hero['html']);
        $this->assertSame([], $hero['links']);
    }

    public function testFiguresCountWhatThereIsNow(): void
    {
        $this->assertSame(
            '<p>1.248 recursos en 2 colecciones</p>',
            $this->home()->html('<p>[recursos] recursos en [Colecciones] colecciones</p>')
        );
        foreach ($this->queries as [, $query]) {
            $this->assertTrue($query['is_public']);
            $this->assertSame(1, $query['site_id']);
        }
    }

    /** The database is only asked for the figures that the page shows. */
    public function testTextWithoutFiguresAsksNothing(): void
    {
        $this->assertSame('<p>12 cursos</p>', $this->home()->html('<p>12 cursos</p>'));
        $this->assertSame([], $this->queries);
    }

    public function testStagesKeepTheOrderOfTheCurriculum(): void
    {
        $row = static fn (string $title, string $notation, string $stage, int $rank, int $count): array => [
            'title' => $title, 'notation' => $notation, 'stage' => $stage, 'rank' => $rank,
            'count' => $count, 'url' => $count ? '/' . $notation : null,
        ];
        $stages = HomeContent::stages([
            $row('2º Primaria', 'P02', 'Educación Primaria', 1, 0),
            $row('1º Primaria', 'P01', 'Educación Primaria', 1, 4),
            $row('6º Infantil de 5 años', 'I06', 'Educación Infantil', 0, 3),
            $row('2º Infantil de 1 año', 'I02', 'Educación Infantil', 0, 0),
            $row('Acceso a la universidad', 'X', 'Otras', 9, 1),
        ]);

        $this->assertSame(['Infantil', 'Primaria', 'Otras'], array_column($stages, 'label'));
        $this->assertSame(
            [['1', 'año'], ['5', 'años']],
            array_map(static fn (array $c): array => [$c['number'], $c['unit']], $stages[0]['courses'])
        );
        $this->assertSame(
            [['1', 'º', '/P01'], ['2', 'º', null]],
            array_map(static fn (array $c): array => [$c['number'], $c['unit'], $c['url']], $stages[1]['courses'])
        );
        // A title without a number is shown whole.
        $this->assertSame('Acceso a la universidad', $stages[2]['courses'][0]['number']);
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
        $this->assertSame([], $hero['links']);
    }

    public function testEmptyBlocks(): void
    {
        $home = $this->home();

        $this->assertSame(['html' => '', 'links' => []], $home->hero(''));
        $this->assertSame('', $home->html('<p>&nbsp;</p>'));
    }

    private function decoded(string $html): string
    {
        return html_entity_decode($html, ENT_NOQUOTES, 'UTF-8');
    }
}
