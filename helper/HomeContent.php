<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * What the home page blocks show: the text that the editors write in plain HTML, with
 * neither classes nor code, and how many resources the catalogue has now for each theme.
 *
 * The HTML comes from Omeka's HTML block, already purified when it was saved. What is
 * returned by html(), or as `title`, `html` or `sections`, is markup to print as is;
 * everything else is plain text or an address still to be escaped.
 *
 * Usage:
 *   $home = $this->plugin('HomeContent')();
 *   $home->hero($html);  // ['title' => …, 'html' => …, 'links' => [['text' => …, 'url' => …]]]
 *   $home->sections($html); // ['html' => …, 'sections' => [html, …]], one per level 3 heading
 *   $home->html($html);  // the same HTML, with its figures and safe links
 *   $home->themes();     // themes that have resources
 */
class HomeContent extends AbstractHelper
{
    private const HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    /** Icon (Material Symbols) of each theme, by its identifier: its name may change. */
    private const ICONS = [
        'tematica:actividad-fisica-y-deporte' => 'sprint',
        'tematica:artes-dibujo-y-musica' => 'palette',
        'tematica:ciencias-de-la-naturaleza' => 'biotech',
        'tematica:ciencias-sociales' => 'public',
        'tematica:competencia-digital-y-medios' => 'devices',
        'tematica:cultura-clasica' => 'account_balance',
        'tematica:economia-y-emprendimiento' => 'savings',
        'tematica:emociones-y-convivencia' => 'diversity_3',
        'tematica:comunidad-educativa-y-orientacion' => 'family_restroom',
        'tematica:filosofia-y-valores' => 'psychology',
        'tematica:igualdad-y-educacion-afectivo-sexual' => 'handshake',
        'tematica:inclusion-y-atencion-a-la-diversidad' => 'accessibility_new',
        'tematica:lengua-y-literatura' => 'menu_book',
        'tematica:lenguas-extranjeras' => 'translate',
        'tematica:matematicas' => 'calculate',
        'tematica:medio-ambiente-y-sostenibilidad' => 'eco',
        'tematica:patrimonio-de-canarias' => 'museum',
        'tematica:salud-y-habitos-saludables' => 'nutrition',
        'tematica:tecnologia-programacion-y-robotica' => 'smart_toy',
    ];

    /** Icon of a theme that is not in the list. */
    private const ICON = 'label';

    public function __invoke(): self
    {
        return $this;
    }

    /**
     * The first heading is the title of the page; a list of links at the end, its shortcuts.
     *
     * @return array{title: string, html: string, links: array<array{text: string, url: string}>}
     */
    public function hero(string $html): array
    {
        $nodes = $this->nodes($html);

        $links = [];
        $last = end($nodes);
        if ($last && $this->is($last, ['ul', 'ol'])) {
            $links = $this->links($last);
            if ($links) {
                array_pop($nodes);
            }
        }

        $title = '';
        $output = '';
        foreach ($nodes as $node) {
            if ($title === '' && $this->is($node, self::HEADINGS)) {
                $title = $this->inner($node);
            } else {
                $output .= $this->outer($node);
            }
        }

        return ['title' => $title, 'html' => $output, 'links' => $links];
    }

    /**
     * A level 3 heading starts a section; what comes before the first one is the introduction.
     *
     * @return array{html: string, sections: string[]}
     */
    public function sections(string $html): array
    {
        $introduction = '';
        $sections = [];
        foreach ($this->nodes($html) as $node) {
            if ($this->is($node, ['h3'])) {
                $sections[] = $this->outer($node);
            } elseif ($sections) {
                $sections[count($sections) - 1] .= $this->outer($node);
            } else {
                $introduction .= $this->outer($node);
            }
        }

        return ['html' => $introduction, 'sections' => $sections];
    }

    /** The HTML of a block, ready to print. */
    public function html(string $html): string
    {
        return implode('', array_map(fn (\DOMElement $node): string => $this->outer($node), $this->nodes($html)));
    }

    /**
     * The themes with resources (dcterms:relation, OERManager ADR-0004), by name.
     *
     * @return array<array{label: string, count: int, url: string, icon: string}>
     */
    public function themes(): array
    {
        $term = $this->getView()->plugin('ThematicAxes')::TERM;
        $themes = [];
        foreach ($this->search([
            'resource_class_term' => 'schema:DefinedTerm',
            'property' => [['property' => 'dcterms:identifier', 'type' => 'sw', 'text' => 'tematica:']],
            'sort_by' => 'title', 'sort_order' => 'asc',
        ]) as $theme) {
            $count = $this->countLinked($term, $theme->id());
            if ($count) {
                $themes[] = [
                    'label' => (string) $theme->displayTitle(),
                    'count' => $count,
                    'url' => $this->searchUrl($term, $theme->id()),
                    'icon' => self::ICONS[(string) $theme->value('dcterms:identifier')] ?? self::ICON,
                ];
            }
        }

        return $themes;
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

    /** @return object[] Items of the installation; none when it lacks that vocabulary. */
    private function search(array $query): array
    {
        try {
            return $this->getView()->api()->search('items', $query)->getContent();
        } catch (\Exception $e) {
            return [];
        }
    }

    private function countLinked(string $term, int $id): int
    {
        $view = $this->getView();

        return $view->api()->search('items', [
            'property' => [['property' => $term, 'type' => 'res', 'text' => $id]],
            'site_id' => $view->currentSite()->id(), 'is_public' => true, 'limit' => 0,
        ])->getTotalResults();
    }

    private function searchUrl(string $term, int $id): string
    {
        return $this->getView()->plugin('Catalogue')()->url([
            'property' => [['property' => $term, 'type' => 'res', 'text' => (string) $id]],
        ]);
    }

    /** [recursos] and [colecciones] are how many there are now. */
    private function figures(string $html): string
    {
        return (string) preg_replace_callback('~\[(recursos|colecciones)\]~iu', function (array $match): string {
            $total = strtolower($match[1]) === 'recursos' ? $this->countItems() : $this->countItemSets();

            return number_format($total, 0, ',', '.');
        }, $html);
    }

    /** @return \DOMElement[] Blocks of the HTML, without the empty ones that the editor leaves. */
    private function nodes(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body>' . $this->figures($html) . '</body></html>',
            LIBXML_NONET
        );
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

    /** A link that is not safe is left as text. */
    private function outer(\DOMElement $node): string
    {
        foreach (iterator_to_array($node->getElementsByTagName('a')) as $link) {
            $url = $this->url($link->getAttribute('href'));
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
