<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Gives a page its own title, description and image: the browser tab, the history,
 * search engines, and the preview that chats and social networks show for its link.
 *
 * Only what the page has is written: without a description or an image there is no tag.
 *
 * Usage, in a page template:
 *   $this->plugin('PageMeta')($item->displayTitle(), $description, $imageUrl, $canonicalUrl);
 */
class PageMeta extends AbstractHelper
{
    /** Search engines and link previews cut longer descriptions. */
    public const MAX_DESCRIPTION = 200;

    /**
     * @param string      $title       Plain text.
     * @param string|null $description Text or HTML.
     * @param string|null $image       Absolute URL.
     * @param string|null $url         Absolute URL of the page.
     */
    public function __invoke(
        string $title,
        ?string $description = null,
        ?string $image = null,
        ?string $url = null
    ): void {
        $view = $this->getView();
        $title = trim($title);
        if ($title !== '') {
            $view->headTitle($title, 'PREPEND');
        }

        $description = self::summary((string) $description);
        if ($description !== '') {
            $view->headMeta()->appendName('description', $description);
        }

        foreach ([
            'og:title' => $title,
            'og:description' => $description,
            'og:image' => (string) $image,
            'og:url' => (string) $url,
        ] as $property => $content) {
            if ($content !== '') {
                $view->headMeta()->appendProperty($property, $content);
            }
        }
        $view->headMeta()->appendProperty('og:type', 'website');
        $view->headMeta()->appendName('twitter:card', $image ? 'summary_large_image' : 'summary');
    }

    /** Plain text on one line, cut at a word. */
    private static function summary(string $text): string
    {
        // A space per tag: «<p>One</p><p>Two</p>» must not become «OneTwo».
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if (mb_strlen($text) <= self::MAX_DESCRIPTION) {
            return $text;
        }
        $cut = mb_substr($text, 0, self::MAX_DESCRIPTION);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' ,;:.') . '…';
    }
}
