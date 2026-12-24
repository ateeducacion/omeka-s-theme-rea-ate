<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use Laminas\Form\Element\Csrf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\CatalogueItem;
use ReaAteTest\Helper\Fake\Renderer;

/**
 * Who gets the edit and delete controls, and the admin CSRF token that goes with
 * them, on the public pages: only a user with a role in the site, and only for the
 * actions Omeka's ACL allows on each item.
 */
class AdminActionsTest extends TestCase
{
    private const MODAL = 'id="delete-confirm-modal"';

    protected function setUp(): void
    {
        Csrf::$created = [];
    }

    /** @param string[] $allowed */
    private function show(bool $hasSiteRole, array $allowed): string
    {
        return $this->renderer($hasSiteRole)->render('omeka/site/item/show', [
            'item' => new CatalogueItem(5, 'Volcanes "vivos"', [], $allowed),
        ]);
    }

    /** @param CatalogueItem[] $items */
    private function browse(bool $hasSiteRole, array $items, string $layout = 'grid'): string
    {
        return $this->renderer($hasSiteRole, ['browse_layout' => $layout])
            ->render('omeka/site/item/browse', ['items' => $items]);
    }

    private function renderer(bool $hasSiteRole, array $settings = []): Renderer
    {
        $params = new class {
            public function fromQuery(): array
            {
                return [];
            }
        };
        return new Renderer([
            'CanEditInCurrentSite' => static fn (): bool => $hasSiteRole,
            'userIsAllowed' => static fn (): bool => true,
            'params' => static fn () => $params,
        ], $settings);
    }

    public static function permissions(): array
    {
        return [
            'visitor' => [false, [], false, false],
            'allowed by the ACL but without a site role' => [false, ['update', 'delete'], false, false],
            'site role but not allowed by the ACL' => [true, [], false, false],
            'may only edit' => [true, ['update'], true, false],
            'may only delete' => [true, ['delete'], false, true],
            'may do both' => [true, ['update', 'delete'], true, true],
        ];
    }

    #[DataProvider('permissions')]
    public function testItemPage(bool $hasSiteRole, array $allowed, bool $edit, bool $delete): void
    {
        $this->assertControls($this->show($hasSiteRole, $allowed), $edit, $delete);
    }

    #[DataProvider('permissions')]
    public function testCatalogueGrid(bool $hasSiteRole, array $allowed, bool $edit, bool $delete): void
    {
        $item = new CatalogueItem(5, 'Volcanes', [], $allowed);
        $this->assertControls($this->browse($hasSiteRole, [$item]), $edit, $delete);
    }

    #[DataProvider('permissions')]
    public function testCatalogueList(bool $hasSiteRole, array $allowed, bool $edit, bool $delete): void
    {
        $item = new CatalogueItem(5, 'Volcanes', [], $allowed);
        $this->assertControls($this->browse($hasSiteRole, [$item], 'list'), $edit, $delete);
    }

    private function assertControls(string $html, bool $edit, bool $delete): void
    {
        // Any edit address counts, also one without the admin path.
        $links = preg_match_all('~href="([^"]*/item/5/edit[^"]*)"~', $html, $matches) ? $matches[1] : [];
        $this->assertSame($edit ? ['/admin/item/5/edit', '/admin/item/5/edit#item-media'] : [], $links, 'edit links');
        $this->assertSame($delete, str_contains($html, 'data-delete-item="5"'), 'delete button');
        // The token is what must never reach a page without a delete button.
        $this->assertSame($delete ? 1 : 0, substr_count($html, self::MODAL), 'dialog');
        $this->assertCount($delete ? 1 : 0, Csrf::$created, 'CSRF tokens created');
    }

    public function testCatalogueDecidesItemByItemAndPrintsOneDialog(): void
    {
        $html = $this->browse(true, [
            new CatalogueItem(1, 'Ajeno', [], []),
            new CatalogueItem(2, 'Propio', [], ['update', 'delete']),
            new CatalogueItem(3, 'También propio', [], ['delete']),
        ]);

        $this->assertStringNotContainsString('data-delete-item="1"', $html);
        $this->assertStringContainsString('data-delete-item="2"', $html);
        $this->assertStringContainsString('data-delete-item="3"', $html);
        $this->assertSame(1, substr_count($html, self::MODAL));
    }

    public function testTheItemPageGoesBackToTheCatalogueAndTheCatalogueReloads(): void
    {
        $this->assertStringContainsString('data-redirect-url="/s/demo/item"', $this->show(true, ['delete']));
        $this->assertStringContainsString(
            'data-redirect-url=""',
            $this->browse(true, [new CatalogueItem(5, 'Volcanes', [], ['delete'])])
        );
    }

    public function testTheTokenLastsAsLongAsOmekasFormsAndIsNotRegenerated(): void
    {
        $html = $this->show(true, ['delete']);

        $this->assertSame([[
            'name' => 'confirmform_csrf',
            'options' => ['csrf_options' => ['timeout' => 43200]],
        ]], Csrf::$created);
        $this->assertStringContainsString('data-csrf-token="token&quot;&lt;1&gt;"', $html);
    }

    public function testTitlesAreEscapedInTheDeleteButton(): void
    {
        $this->assertStringContainsString(
            'data-item-title="Volcanes &quot;vivos&quot;"',
            $this->show(true, ['delete'])
        );
    }
}
