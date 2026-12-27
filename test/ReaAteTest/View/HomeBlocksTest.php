<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Renderer;

/** Block templates of the home page (view/common/block-template). */
class HomeBlocksTest extends TestCase
{
    private function render(string $template, string $html): string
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
        $response = new class {
            public function getContent(): array
            {
                return [new CatalogueItem(7, 'Aves <del> Teide')];
            }
        };
        $api = new class($response) {
            /** @var object */
            private $response;
            public function __construct(object $response)
            {
                $this->response = $response;
            }
            public function search(): object
            {
                return $this->response;
            }
        };

        return (new Renderer([
            'params' => $this->params(),
            'api' => static fn () => $api,
            'themeSettingAsset' => static fn () => null,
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

        $this->assertCount(5, $declared);
        foreach ($declared as $key) {
            $folder = strpos($key, 'page_') === 0 ? 'page-template' : 'block-template';
            $name = substr($key, strrpos($key, '.') + 1);
            $this->assertFileExists("$root/view/common/$folder/$name.phtml");
        }
    }

    public function testHeroHasOneTitleASearchFormAndTheNewestResource(): void
    {
        $html = $this->render('home-hero', '<h2>Título</h2><p>Texto</p>');

        $this->assertSame(1, substr_count($html, '<h1>'));
        $this->assertStringContainsString('id="home-search-form"', $html);
        $this->assertStringContainsString('placeholder=', $html);
        $this->assertStringContainsString('Aves &lt;del&gt; Teide', $html);
        $this->assertStringContainsString('home-illustration.svg', $html);
    }

    public function testCardsLinkOnlyWhenTheyHaveWhere(): void
    {
        $html = $this->render('home-cards', '<h3>Familias</h3><p><a href="/item">Ver</a></p><h3>A &amp; B</h3><p>Texto</p>');

        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringContainsString('groups', $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }

    public function testStatsWithoutAListPrintNothing(): void
    {
        $this->assertSame('', trim($this->render('home-stats', '<p>Texto</p>')));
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
