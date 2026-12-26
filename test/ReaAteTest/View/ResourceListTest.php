<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Renderer;

/** Lists that visitors make in their browser and share by address (/item?id=1,2&lista=Name). */
class ResourceListTest extends TestCase
{
    private function browse(array $query, array $settings = []): string
    {
        $params = new class ($query) {
            public function __construct(private array $query)
            {
            }
            public function fromQuery(): array
            {
                return $this->query;
            }
        };

        return (new Renderer([
            'params' => static fn () => $params,
            'CanEditInCurrentSite' => static fn (): bool => false,
        ], $settings))
            ->render('omeka/site/item/browse', ['items' => [new CatalogueItem(5, 'Volcanes')]]);
    }

    public function testShowsTheNameAndTheToolsOfAList(): void
    {
        $html = $this->browse(['id' => '5,9,x', 'lista' => '<b>Mar</b>']);

        $this->assertStringContainsString('&lt;b&gt;Mar&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Mar', $html);
        $this->assertStringContainsString('Lista creada por una persona que usa el sitio.', $html);
        $this->assertStringContainsString('data-ids="5,9"', $html);
        $this->assertStringNotContainsString('id="resource-browse-search"', $html);
    }

    public function testTakesOddAddresses(): void
    {
        $this->assertStringContainsString('Lista de recursos', $this->browse(['id' => ['5'], 'lista' => ['x']]));
        $this->assertStringNotContainsString('resource-list-tools', $this->browse(['id' => '5']));
        $this->assertStringNotContainsString('resource-list-tools', $this->browse(['lista' => 'Mar']));
    }

    public function testTheSettingTakesEverythingAway(): void
    {
        $this->assertStringContainsString('data-list-item="5"', $this->browse([]));

        $html = $this->browse(['id' => '5', 'lista' => 'Mar'], ['resource_lists' => '0']);
        $this->assertStringNotContainsString('data-list-item', $html);
        $this->assertStringNotContainsString('resource-list-tools', $html);
        $this->assertStringNotContainsString('Mar<', $html);
    }
}
