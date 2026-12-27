<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

/** The files of a resource: what each one is, and the button to download it. */
class MediaFilesTest extends TestCase
{
    private function media(int $id, string $title, ?string $extension, ?int $size): object
    {
        return new class ($id, $title, $extension, $size) {
            public function __construct(
                private int $id,
                private string $title,
                private ?string $extension,
                private ?int $size
            ) {
            }
            public function id(): int
            {
                return $this->id;
            }
            public function displayTitle(): string
            {
                return $this->title;
            }
            public function extension(): ?string
            {
                return $this->extension;
            }
            public function size(): ?int
            {
                return $this->size;
            }
            public function renderer(): string
            {
                return 'file';
            }
            public function render(): string
            {
                return '<img alt="">';
            }
            public function originalUrl(): string
            {
                return '/files/original/' . $this->id;
            }
            public function mediaType(): string
            {
                return 'application/octet-stream';
            }
        };
    }

    private function files(object ...$media): string
    {
        $resource = new class ($media) {
            public function __construct(private array $media)
            {
            }
            public function media(): array
            {
                return $this->media;
            }
            public function displayTitle(): string
            {
                return 'Ceremonia';
            }
        };

        return (new Renderer())->render('common/resource-page-block-layout/media-embeds', ['resource' => $resource]);
    }

    public function testTellsFilesWithTheSameNameApart(): void
    {
        $html = $this->files(
            $this->media(1, 'Descripción', 'odt', 1169091),
            $this->media(2, 'Descripción', 'pdf', 575705)
        );

        $this->assertSame(2, substr_count($html, '<p class="media-file__name">Descripción</p>'));
        $this->assertStringContainsString('<p class="media-file__facts">ODT · 1,1 MB</p>', $html);
        $this->assertStringContainsString('<p class="media-file__facts">PDF · 562 KB</p>', $html);
        $this->assertStringContainsString('Descargar<span class="screen-reader-text">: Descripción PDF · 562 KB</span>', $html);
    }

    public function testShowsOnlyWhatIsKnown(): void
    {
        $html = $this->files($this->media(1, '<b>x</b>', null, null));
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;</p>', $html);
        $this->assertStringNotContainsString('media-file__facts', $html);

        $this->assertStringContainsString('ZIP · 1 KB<', $this->files($this->media(1, 'x', 'zip', 12)));
        $this->assertStringContainsString('ZIP · 2 MB<', $this->files($this->media(1, 'x', 'zip', 2097152)));
        $this->assertStringContainsString('ZIP · 1,5 GB<', $this->files($this->media(1, 'x', 'zip', 1610612736)));
    }

    public function testAFileWithoutTitleTakesTheNameOfTheResource(): void
    {
        $html = $this->files($this->media(1, '4ec977c4a1b2c3d4e5f60718.pdf', 'pdf', 2048));

        $this->assertStringContainsString('<p class="media-file__name">Ceremonia</p>', $html);
    }

    public function testCopyingTheLinkAndTheCodeStaysAvailable(): void
    {
        $html = $this->files($this->media(1, 'x', 'pdf', 2048));

        $this->assertSame(2, substr_count($html, 'class="media-action media-copy"'));
        $this->assertStringContainsString('data-copy-text="/files/original/1"', $html);
    }
}
