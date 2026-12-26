<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class PageMetaTest extends TestCase
{
    /** @return array<string, string> */
    private function meta(...$arguments): array
    {
        $meta = new class {
            public array $tags = [];
            public function appendName(string $name, string $content): void
            {
                $this->tags[$name] = $content;
            }
            public function appendProperty(string $name, string $content): void
            {
                $this->tags[$name] = $content;
            }
        };
        (new Renderer([
            'headMeta' => static fn () => $meta,
            'headTitle' => static function (string $title, string $position) use ($meta): void {
                $meta->tags['title'] = $position . ' ' . $title;
            },
        ]))->plugin('PageMeta')(...$arguments);

        return $meta->tags;
    }

    public function testAResourceDescribesItself(): void
    {
        $this->assertSame([
            'title' => 'PREPEND Volcanes',
            'description' => 'Uno & dos Tres',
            'og:title' => 'Volcanes',
            'og:description' => 'Uno & dos Tres',
            'og:image' => 'https://example.org/i.jpg',
            'og:url' => 'https://example.org/item/5',
            'og:type' => 'website',
            'twitter:card' => 'summary_large_image',
        ], $this->meta(
            ' Volcanes ',
            "<p>Uno &amp; dos</p><p>Tres</p>\n",
            'https://example.org/i.jpg',
            'https://example.org/item/5'
        ));
    }

    public function testWhatIsMissingHasNoTagAndLongTextIsCutAtAWord(): void
    {
        $this->assertSame(['title', 'og:title', 'og:type', 'twitter:card'], array_keys($this->meta('Volcanes')));

        $description = $this->meta('Volcanes', str_repeat('palabra ', 60))['description'];
        $this->assertLessThanOrEqual(201, mb_strlen($description));
        $this->assertStringEndsWith('palabra…', $description);
    }
}
