<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Value;

/** What a card of the catalogue shows, and the links that the menu adds on small screens. */
class ResourceCardTest extends TestCase
{
    private function badge(string $type): string
    {
        return (new Renderer())->render('common/resource-type-badge', ['resourceTypeValue' => new Value($type)]);
    }

    public function testTheBadgeLeavesTheFamilyToTheTitleAndToScreenReaders(): void
    {
        $html = $this->badge('Contenidos multimedia: vídeos (tutoriales, lecciones, documentales) & más');

        $this->assertStringContainsString('title="Contenidos multimedia: vídeos (tutoriales', $html);
        $this->assertStringContainsString(
            '<span class="screen-reader-text">Contenidos multimedia: </span>'
                . 'Vídeos (tutoriales, lecciones, documentales) &amp; más</span>',
            $html
        );
        $this->assertStringContainsString('smart_display', $html);
    }

    public function testABadgeWithoutFamilyStaysWhole(): void
    {
        foreach (['Mapa conceptual' => 'Mapa conceptual', 'Tipo:' => 'Tipo:', '10:30' => '10:30'] as $type => $shown) {
            $html = $this->badge((string) $type);
            $this->assertStringContainsString('<span>' . $shown . '</span>', $html);
            $this->assertStringNotContainsString('title=', $html);
        }
        $this->assertStringContainsString(
            '<span>Learning Activity</span>',
            $this->badge('http://purl.org/dcx/lrmi-vocabs/learningActivity')
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('views')]
    public function testTheSaveButtonSitsAtTheFootWithTheDate(string $view): void
    {
        $params = new class ($view) {
            public function __construct(private string $view)
            {
            }
            public function fromQuery(): array
            {
                return ['view' => $this->view];
            }
        };
        $html = (new Renderer([
            'params' => static fn () => $params,
            'CanEditInCurrentSite' => static fn (): bool => false,
        ]))->render('omeka/site/item/browse', ['items' => [new CatalogueItem(5, 'Volcanes')]]);

        $this->assertSame(1, substr_count($html, 'data-list-item="5"'));
        $this->assertMatchesRegularExpression(
            '~<div class="resource-catalog-footer">\s*<time[^>]*>[^<]*</time>\s*<button[^>]*data-list-item="5"~',
            $html
        );
    }

    /** @return array<string, string[]> */
    public static function views(): array
    {
        return ['grid' => ['grid'], 'list' => ['list']];
    }

    public function testTheMenuOffersTheAdvancedSearchAndTheAccount(): void
    {
        $visitor = (new Renderer(['identity' => static fn () => null]))->render('common/menu-drawer');
        $this->assertStringContainsString('>Advanced search</a>', $visitor);
        $this->assertStringContainsString('>Login</a>', $visitor);
        $this->assertStringNotContainsString('Logout', $visitor);

        $user = (new Renderer(['identity' => static fn () => new \stdClass()]))->render('common/menu-drawer');
        $this->assertStringContainsString('>Logout</a>', $user);
        $this->assertStringNotContainsString('>Login</a>', $user);
    }
}
