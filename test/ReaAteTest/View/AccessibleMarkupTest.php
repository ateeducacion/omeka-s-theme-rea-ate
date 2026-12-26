<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;

/**
 * Accessibility faults that can be seen in the source of the templates, found in the
 * evaluation of 2026-12-25. Contrast and keyboard use still need a browser.
 */
class AccessibleMarkupTest extends TestCase
{
    /** @return array<string, string> Source of each template, by path. */
    private function templates(): array
    {
        $root = dirname(__DIR__, 3) . '/view';
        $templates = [];
        $folder = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        foreach (new \RecursiveIteratorIterator($folder) as $file) {
            // The PHP inside a tag has its own angle brackets, which would end it for the patterns below.
            $templates[substr($file->getPathname(), strlen($root) + 1)] =
                preg_replace('/<\?(?:php|=).*?(?:\?>|\z)/s', '{php}', (string) file_get_contents($file->getPathname()));
        }
        $this->assertGreaterThan(30, count($templates));

        return $templates;
    }

    private function assertEveryTag(string $tag, string $needs, string $why): void
    {
        foreach ($this->templates() as $name => $source) {
            preg_match_all($tag, $source, $found);
            foreach ($found[0] as $html) {
                $this->assertMatchesRegularExpression($needs, $html, $name . ': ' . $why);
            }
        }
    }

    public function testIconNamesAreNotReadAloud(): void
    {
        $this->assertEveryTag(
            '/<span\b[^>]*material-symbols-outlined[^>]*>/',
            '/aria-hidden="true"/',
            'a screen reader would say the name of the icon'
        );
    }

    public function testImagesHaveAlternativeTextAndFramesATitle(): void
    {
        $this->assertEveryTag('/<img\b[^>]*>/', '/\salt=/', 'image without alt');
        $this->assertEveryTag('/<iframe\b[^>]*>/', '/\stitle=/', 'frame without title');
    }

    public function testTheHeaderDoesNotRepeatIds(): void
    {
        $header = (string) file_get_contents(dirname(__DIR__, 3) . '/view/common/header.phtml');
        preg_match_all("~partial\('common/search-form'(.*?)\)~", $header, $forms);

        $this->assertSame($forms[1], array_unique($forms[1]));
    }
}
