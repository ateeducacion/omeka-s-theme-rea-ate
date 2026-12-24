<?php

declare(strict_types=1);

namespace ReaAteTest\View;

use PHPUnit\Framework\TestCase;

/**
 * The theme serves its own fonts: a font host in a template or a stylesheet would send
 * the IP address of every visitor to a third party again.
 */
class OwnFontsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    public function testNothingLoadsFontsFromAThirdParty(): void
    {
        $checked = 0;
        foreach (['view', 'helper', 'asset/css', 'asset/js', 'asset/sass'] as $folder) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                $this->assertDoesNotMatchRegularExpression(
                    '~fonts\.(googleapis|gstatic)\.com|use\.typekit\.net|fonts\.bunny\.net~',
                    (string) file_get_contents($file->getPathname()),
                    $file->getPathname()
                );
                $checked++;
            }
        }
        $this->assertGreaterThan(50, $checked);
    }

    public function testTheStylesheetFindsEveryFont(): void
    {
        $css = (string) file_get_contents(self::ROOT . 'asset/css/style.css');
        preg_match_all('~@font-face\{[^}]*url\(["\']?([^)"\']+)~', $css, $matches);

        $this->assertCount(4, $matches[1]);
        foreach ($matches[1] as $url) {
            $path = self::ROOT . 'asset/css/' . $url;
            $this->assertFileExists($path);
            $this->assertSame('wOF2', file_get_contents($path, false, null, 0, 4), $url);
        }
    }
}
