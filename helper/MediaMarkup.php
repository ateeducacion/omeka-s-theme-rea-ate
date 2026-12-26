<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Renders a media and completes what the viewer modules leave out of their HTML:
 *
 * - ExeLearning: the frame has no title, so a screen reader announces only «frame»;
 *   the package downloads under the hash Omeka stores it as; and two buttons with
 *   nearly the same name open it in a new tab and in full screen.
 * - LearningObjectAdapter: the SCORM card is always in English, and the package
 *   downloads under its hash.
 *
 * The HTML belongs to the modules: each change looks for one known piece and leaves
 * the rest alone, so another version of a module at worst prints what it did before.
 *
 * Usage:
 *   echo $this->plugin('MediaMarkup')($media, (string) $resource->displayTitle(), $downloadName);
 */
class MediaMarkup extends AbstractHelper
{
    /** Fixed texts of LearningObjectAdapter, longest first: strtr() takes the longest match. */
    private const SCORM_TEXTS = [
        'Launch SCORM Package in new window', // @translate
        'Download original SCORM package file', // @translate
        'Launch SCORM Package', // @translate
        'Download Package', // @translate
        'SCORM Version:', // @translate
        'File Size:', // @translate
        'Type:', // @translate
    ];

    /**
     * @param \Omeka\Api\Representation\MediaRepresentation $media
     * @param string      $title        Name of the content, for the frame.
     * @param string|null $downloadName Name to save the file under, with its extension.
     */
    public function __invoke($media, string $title, ?string $downloadName = null): string
    {
        $html = (string) $media->render();

        return $media->renderer() === 'LearningObject'
            ? $this->scorm($html, $downloadName)
            : $this->exeLearning($html, $title, $downloadName);
    }

    /**
     * The title of a package, or the resource's when it has none: Omeka then gives the
     * source, which is the name of the stored file («4ec977c4….elpx») or the address it
     * was imported from.
     */
    public function title($media, string $resourceTitle): string
    {
        $title = trim((string) $media->displayTitle());

        return $title === '' || preg_match('~^(https?://.*|[0-9a-f]{16,}(\.\w+)?)$~i', $title)
            ? $resourceTitle
            : $title;
    }

    private function exeLearning(string $html, string $title, ?string $downloadName): string
    {
        $escape = $this->getView()->plugin('escapeHtmlAttr');
        $translate = $this->getView()->plugin('translate');

        $html = $this->replace('/<iframe\b(?![^>]*\stitle=)/i', '<iframe title="' . $escape($title) . '"', $html);
        if ($downloadName !== null) {
            // The module adds the extension of the format chosen to this name.
            $slug = preg_replace('/\.[a-z0-9]{1,10}$/', '', $downloadName);
            $html = $this->replace('/\sdata-slug="[^"]*"/', ' data-slug="' . $escape($slug) . '"', $html);
        }

        return $this->replace(
            '~(<a\b[^>]*\bexelearning-open-tab-btn\b[^>]*>(?:\s*<span\b[^>]*></span>)?)[^<]*(</a>)~',
            null,
            $html,
            static fn (array $m): string => $m[1] . ' ' . $escape($translate('Open in a new tab')) . $m[2]
        );
    }

    private function scorm(string $html, ?string $downloadName): string
    {
        $escape = $this->getView()->plugin('escapeHtmlAttr');
        $translate = $this->getView()->plugin('translate');

        $texts = [];
        foreach (self::SCORM_TEXTS as $text) {
            $texts[$text] = $escape($translate($text));
        }
        $html = strtr($html, $texts);
        if ($downloadName === null) {
            return $html;
        }

        return $this->replace(
            '~<a\b[^>]*\bscorm-download-btn\b[^>]*>~',
            null,
            $html,
            static fn (array $m): string => preg_replace_callback(
                '/\sdownload(?:="[^"]*")?(?=[\s>])/',
                static fn (): string => ' download="' . $escape($downloadName) . '"',
                $m[0],
                1
            ) ?? $m[0]
        );
    }

    /** Titles may hold «$1» or «\1»: always replace through a callback. */
    private function replace(string $pattern, ?string $with, string $html, ?callable $callback = null): string
    {
        return preg_replace_callback($pattern, $callback ?? static fn (): string => (string) $with, $html, 1) ?? $html;
    }
}
