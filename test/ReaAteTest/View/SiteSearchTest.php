<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\SitePage;

/** Results of the site search (view/omeka/site/index/search.phtml). */
class SiteSearchTest extends TestCase
{
    private function search(string $query, array $results): string
    {
        return (new Renderer())->render('omeka/site/index/search', ['query' => $query, 'results' => $results]);
    }

    /** Regression: site pages have no displayTitle(), so finding one gave a 500 error. */
    public function testListsSitePagesByTheirTitle(): void
    {
        $html = $this->search('agua', [
            'site_pages' => ['total' => 1, 'resources' => [new SitePage('El agua <en> Canarias')]],
        ]);

        $this->assertStringContainsString('Páginas del sitio', $html);
        $this->assertStringContainsString('El agua &lt;en&gt; Canarias', $html);
    }

    public function testMixesItemsPagesAndCollections(): void
    {
        $html = $this->search('agua', [
            'items' => ['total' => 9, 'resources' => [
                new CatalogueItem(5, 'Ciclo del agua', ['schema:about' => ['Biología']]),
            ]],
            'site_pages' => ['total' => 1, 'resources' => [new SitePage('Ayuda')]],
            'item_sets' => ['total' => 1, 'resources' => [new CatalogueItem(8, 'Colección del agua')]],
        ]);

        $this->assertStringContainsString('9 recursos encontrados', $html);
        $this->assertStringContainsString('Ver todos los resultados (9 recursos)', $html);
        foreach (['Ciclo del agua', 'Biología', 'Ayuda', 'Colección del agua'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function testSaysWhenThereIsNothingToShow(): void
    {
        $this->assertStringContainsString('No hemos encontrado recursos', $this->search('agua', []));
        $this->assertStringContainsString('Introduce un término de búsqueda.', $this->search(' ', []));
    }

    public function testEscapesTheQuery(): void
    {
        $html = $this->search('<script>x</script>', []);
        $this->assertStringNotContainsString('<script>', $html);
    }

    /** With one catalogue the resources are listed there: here, how many and the way to them. */
    public function testLeavesTheResourcesToTheCatalogue(): void
    {
        $catalogue = new class {
            public function path(): string
            {
                return '/s/demo/rea';
            }
            public function url(array $query): string
            {
                return '/s/demo/rea?q=' . $query['fulltext_search'];
            }
        };
        $html = (new Renderer(['Catalogue' => static fn () => $catalogue]))->render('omeka/site/index/search', [
            'query' => 'agua',
            'results' => ['items' => ['total' => 9, 'resources' => [new CatalogueItem(5, 'Ciclo del agua')]]],
        ]);

        $this->assertStringNotContainsString('Ciclo del agua', $html);
        $this->assertStringContainsString('/s/demo/rea?q=agua', $html);
        $this->assertStringContainsString('9 recursos', $html);
        $this->assertStringNotContainsString('No hemos encontrado', $html);
    }
}
