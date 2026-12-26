<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Renderer;

class MediaMarkupTest extends TestCase
{
    private function media(string $renderer, string $html, string $title = ''): object
    {
        return new class ($renderer, $html, $title) {
            public function __construct(private string $renderer, private string $html, private string $title)
            {
            }
            public function renderer(): string
            {
                return $this->renderer;
            }
            public function render(): string
            {
                return $this->html;
            }
            public function displayTitle(): string
            {
                return $this->title;
            }
        };
    }

    public function testThePackageViewerGetsATitleAndAReadableFileName(): void
    {
        $html = (new Renderer())->plugin('MediaMarkup')($this->media(
            'exelearning_renderer',
            '<div data-slug="4ec977">'
                . '<a class="button exelearning-open-tab-btn" href="/x"><span class="i"></span> Abrir</a></div>'
                . '<iframe id="f" src="/x"></iframe>'
        ), 'Robot "$1"', 'Robot $1.elpx');

        $this->assertStringContainsString('<iframe title="Robot &quot;$1&quot;" id="f" src="/x">', $html);
        $this->assertStringContainsString('data-slug="Robot $1"', $html);
        $this->assertStringContainsString('<span class="i"></span> Open in a new tab</a>', $html);
    }

    public function testATitleSetByTheModuleIsKept(): void
    {
        $html = '<iframe src="/x" title="Mine"></iframe>';
        $markup = (new Renderer())->plugin('MediaMarkup');

        $this->assertSame($html, $markup($this->media('exelearning_renderer', $html), 'Robot'));
    }

    public function testTheScormCardSpeaksTheLanguageOfTheSite(): void
    {
        $es = ['Launch SCORM Package' => 'Abrir', 'Download Package' => 'Descargar'];
        $renderer = new Renderer(['translate' => static fn (string $text): string => $es[$text] ?? $text]);
        $html = $renderer->plugin('MediaMarkup')($this->media(
            'LearningObject',
            '<a href="/a" class="btn scorm-launch-btn">Launch SCORM Package</a>'
                . '<a href="/files/original/a5.zip" class="btn scorm-download-btn" download title="t">'
                . 'Download Package</a>'
        ), 'IPE II', 'IPE "II".zip');

        $this->assertStringContainsString('>Abrir</a>', $html);
        $this->assertStringContainsString('download="IPE &quot;II&quot;.zip" title="t">Descargar</a>', $html);
        $this->assertStringContainsString('<a href="/a" class="btn scorm-launch-btn">', $html);
    }

    public function testAStoredFileNameIsNotATitle(): void
    {
        $markup = (new Renderer())->plugin('MediaMarkup');
        $hash = '4ec977c454f373e3e0323c4c75088d85a47ebf5e.elpx';

        $this->assertSame('Robot', $markup->title($this->media('', '', $hash), 'Robot'));
        $this->assertSame('Robot', $markup->title($this->media('', ''), 'Robot'));
        $this->assertSame('Guía', $markup->title($this->media('', '', 'Guía'), 'Robot'));
        // Without a title, Omeka gives the source: the address of an imported package.
        $url = 'https://example.org/files/original/' . $hash;
        $this->assertSame('Robot', $markup->title($this->media('', '', $url), 'Robot'));
    }
}
