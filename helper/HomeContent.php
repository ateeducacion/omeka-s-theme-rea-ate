<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Reads the parts of the home page out of the plain HTML that the editors write, so
 * that they need neither classes nor code: headings, paragraphs, lists and links.
 *
 * The HTML comes from Omeka's HTML block, already purified when it was saved. What is
 * returned under an `html` key is markup to print as is; everything else is plain text
 * or an address still to be escaped.
 *
 * Usage:
 *   $home = $this->plugin('HomeContent')();
 *   $home->hero($html);  // ['html' => …, 'buttons' => [['text' => …, 'url' => …]]]
 *   $home->cards($html); // ['html' => …, 'cards' => [['title' => …, 'html' => …, …]]]
 *   $home->stats($html); // [['number' => '74', 'label' => 'recursos']]
 */
class HomeContent extends AbstractHelper
{
    private const HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    public function __invoke(): self
    {
        return $this;
    }

    /**
     * The first heading is the title of the page; a list of links at the end, its buttons.
     *
     * @return array{html: string, buttons: array<array{text: string, url: string}>}
     */
    public function hero(string $html): array
    {
        $nodes = $this->nodes($html);

        $buttons = [];
        $last = end($nodes);
        if ($last && $this->is($last, ['ul', 'ol'])) {
            $buttons = $this->links($last);
            if ($buttons) {
                array_pop($nodes);
            }
        }

        $output = '';
        $hasTitle = false;
        foreach ($nodes as $node) {
            $isTitle = !$hasTitle && $this->is($node, self::HEADINGS);
            $hasTitle = $hasTitle || $isTitle;
            $output .= $isTitle ? '<h1>' . $this->inner($node) . '</h1>' : $this->outer($node);
        }

        return ['html' => $output, 'buttons' => $buttons];
    }

    /**
     * Each level 3 heading starts a card, which leads to the last link written in it.
     * What comes before the first one introduces them all.
     *
     * @return array{html: string, cards: array<array{title: string, html: string, text: string, url: string}>}
     */
    public function cards(string $html): array
    {
        $intro = '';
        $cards = [];
        foreach ($this->nodes($html) as $node) {
            if ($this->is($node, ['h3'])) {
                $cards[] = ['title' => $this->text($node), 'html' => '', 'text' => '', 'url' => ''];
                continue;
            }
            if (!$cards) {
                $intro .= $this->outer($node);
                continue;
            }
            $current = count($cards) - 1;
            $links = $this->links($node);
            if ($links) {
                $link = end($links);
                $cards[$current]['text'] = $link['text'];
                $cards[$current]['url'] = $link['url'];
                // A paragraph that is only the link is the button, not text of the card.
                if ($this->text($node) === $link['text']) {
                    continue;
                }
            }
            $cards[$current]['html'] .= $this->outer($node, true);
        }

        return ['html' => $intro, 'cards' => $cards];
    }

    /**
     * Each element of the list is a figure: the text in bold, and what it counts.
     * [recursos] and [colecciones] are replaced by how many there are now.
     *
     * @return array<array{number: string, label: string}>
     */
    public function stats(string $html): array
    {
        $stats = [];
        foreach ($this->nodes($html) as $list) {
            if (!$this->is($list, ['ul', 'ol'])) {
                continue;
            }
            foreach ($list->getElementsByTagName('li') as $item) {
                $bold = $item->getElementsByTagName('strong')->item(0)
                    ?? $item->getElementsByTagName('b')->item(0);
                $number = $bold ? $this->text($bold) : '';
                if ($bold) {
                    $bold->parentNode->removeChild($bold);
                }
                $label = $this->text($item);
                if ($number !== '' || $label !== '') {
                    $stats[] = ['number' => $this->count($number), 'label' => $label];
                }
            }
        }

        return $stats;
    }

    /** Resources of the site that any visitor can see. */
    public function countItems(): int
    {
        $view = $this->getView();

        return $view->api()->search('items', [
            'site_id' => $view->currentSite()->id(), 'is_public' => true, 'limit' => 0,
        ])->getTotalResults();
    }

    /** Collections of the site with some resource, the ones that its page lists. */
    public function countItemSets(): int
    {
        $view = $this->getView();
        $siteId = $view->currentSite()->id();
        $sets = $view->api()->search('item_sets', ['site_id' => $siteId, 'is_public' => true])->getContent();

        return count(array_filter($sets, static fn ($set): bool => $view->api()->search('items', [
            'item_set_id' => $set->id(), 'site_id' => $siteId, 'is_public' => true, 'limit' => 0,
        ])->getTotalResults() > 0));
    }

    /** The newest public resource of the site; null when there is none. */
    public function newestItem(): ?object
    {
        $view = $this->getView();
        $items = $view->api()->search('items', [
            'site_id' => $view->currentSite()->id(), 'is_public' => true,
            'sort_by' => 'created', 'sort_order' => 'desc', 'limit' => 1,
        ])->getContent();

        return $items[0] ?? null;
    }

    /**
     * Address that an editor wrote, or null when it is not safe. Without «https://» or
     * a first «/» it starts at the site («item?q=agua»), so the page can be copied to
     * another site with its links.
     */
    public function url(string $url): ?string
    {
        $url = trim($url);
        if ($url !== '' && !preg_match('~^([a-z][a-z0-9+.\-]*:|[/\\\\#])~i', $url)) {
            $url = rtrim((string) $this->getView()->currentSite()->siteUrl(), '/') . '/' . $url;
        }

        return $this->getView()->plugin('SafeUrl')($url);
    }

    private function count(string $number): string
    {
        return (string) preg_replace_callback('~\[(recursos|colecciones)\]~iu', function (array $match): string {
            $total = strtolower($match[1]) === 'recursos' ? $this->countItems() : $this->countItemSets();

            return number_format($total, 0, ',', '.');
        }, $number);
    }

    /** @return \DOMElement[] Blocks of the HTML, without the empty ones that the editor leaves. */
    private function nodes(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);
        $nodes = [];
        foreach ($body ? iterator_to_array($body->childNodes) : [] as $node) {
            if ($node instanceof \DOMText && $this->text($node) !== '') {
                $paragraph = $document->createElement('p');
                $body->replaceChild($paragraph, $node);
                $paragraph->appendChild($node);
                $node = $paragraph;
            }
            if ($node instanceof \DOMElement
                && ($this->text($node) !== '' || $node->getElementsByTagName('img')->length)
            ) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /** @return array<array{text: string, url: string}> Links with a text and a safe address. */
    private function links(\DOMElement $node): array
    {
        $links = [];
        foreach ($node->getElementsByTagName('a') as $link) {
            $url = $this->url($link->getAttribute('href'));
            $text = $this->text($link);
            if ($url !== null && $text !== '') {
                $links[] = ['text' => $text, 'url' => $url];
            }
        }

        return $links;
    }

    private function is(\DOMNode $node, array $tags): bool
    {
        return in_array($node->nodeName, $tags, true);
    }

    /** Text in a single line; the editor uses non-breaking spaces for the empty ones. */
    private function text(\DOMNode $node): string
    {
        return trim((string) preg_replace('~[\s\x{00A0}]+~u', ' ', $node->textContent));
    }

    /** @param bool $unlink Leave the links as text: the whole card is already one. */
    private function outer(\DOMElement $node, bool $unlink = false): string
    {
        foreach (iterator_to_array($node->getElementsByTagName('a')) as $link) {
            $url = $unlink ? null : $this->url($link->getAttribute('href'));
            if ($url !== null) {
                $link->setAttribute('href', $url);
                continue;
            }
            while ($link->firstChild) {
                $link->parentNode->insertBefore($link->firstChild, $link);
            }
            $link->parentNode->removeChild($link);
        }

        return (string) $node->ownerDocument->saveHTML($node);
    }

    private function inner(\DOMElement $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument->saveHTML($child);
        }

        return $html;
    }
}
