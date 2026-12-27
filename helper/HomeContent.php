<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * What the home page blocks show: the text that the editors write in plain HTML, with
 * neither classes nor code, and what the catalogue has now for each course and theme.
 *
 * The HTML comes from Omeka's HTML block, already purified when it was saved. What is
 * returned under an `html` key, or by html(), is markup to print as is; everything else
 * is plain text or an address still to be escaped.
 *
 * Usage:
 *   $home = $this->plugin('HomeContent')();
 *   $home->hero($html);  // ['html' => …, 'links' => [['text' => …, 'url' => …]]]
 *   $home->html($html);  // the same HTML, with its figures and safe links
 *   $home->courses();    // stages, each with its courses and how many resources they have
 *   $home->themes();     // themes that have resources
 */
class HomeContent extends AbstractHelper
{
    private const HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    public function __invoke(): self
    {
        return $this;
    }

    /**
     * The first heading is the title of the page; a list of links at the end, its shortcuts.
     *
     * @return array{html: string, links: array<array{text: string, url: string}>}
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

        $output = '';
        $hasTitle = false;
        foreach ($nodes as $node) {
            $isTitle = !$hasTitle && $this->is($node, self::HEADINGS);
            $hasTitle = $hasTitle || $isTitle;
            $output .= $isTitle ? '<h1>' . $this->inner($node) . '</h1>' : $this->outer($node);
        }

        return ['html' => $output, 'links' => $links];
    }

    /** The HTML of a block, ready to print. */
    public function html(string $html): string
    {
        return implode('', array_map(fn (\DOMElement $node): string => $this->outer($node), $this->nodes($html)));
    }

    /**
     * The courses of the curriculum in use, by stage, from the first to the last. Those
     * without resources are there too, with no address: the path is shown whole.
     *
     * @return array<array{label: string, courses: array}> Empty without the curriculum.
     */
    public function courses(): array
    {
        $view = $this->getView();
        $anchor = $view->plugin('CurriculumAnchor');
        $term = (string) $view->themeSetting('curriculum_anchor_level_property') ?: 'lrmi:educationalLevel';

        $rows = [];
        // Current terms only: retired ones carry skos:changeNote.
        foreach ($this->search(['resource_class_term' => 'cur:Curso', 'property' => [
            ['property' => $anchor::CUR_STAGE, 'type' => 'ex'],
            ['joiner' => 'and', 'property' => 'skos:changeNote', 'type' => 'nex'],
        ]]) as $course) {
            $notation = (string) $course->value('skos:notation');
            $stageValue = $course->value($anchor::CUR_STAGE);
            $stage = $stageValue ? $stageValue->valueResource() : null;
            if (!$stage) {
                continue;
            }
            $count = $this->countLinked($term, $course->id());
            $rows[] = [
                'title' => (string) $course->displayTitle(),
                'notation' => $notation,
                'stage' => (string) $stage->displayTitle(),
                'rank' => $anchor::stageRank(
                    (string) $stage->value('skos:notation'),
                    (string) $stage->value('schema:position'),
                    $anchor->stageOrder()
                ),
                'count' => $count,
                'url' => $count ? $this->searchUrl($term, $course->id()) : null,
            ];
        }

        return self::stages($rows);
    }

    /**
     * @param array[] $rows Courses with their title, notation, stage and rank of the stage.
     * @return array<array{label: string, courses: array}>
     */
    public static function stages(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int
            => [$a['rank'], $a['stage']] <=> [$b['rank'], $b['stage']]
                ?: strnatcmp($a['notation'] . $a['title'], $b['notation'] . $b['title']));

        $stages = [];
        foreach ($rows as $row) {
            // «6º Infantil de 5 años» is known by its age; «3º ESO», by its number.
            $number = $row['title'];
            $unit = '';
            $stage = $row['stage'];
            if (preg_match('~^(\d+)\s*\.?\s*([ºª°])\s*(\S+)(?:.*?\b(\d+)\s+(años?))?~u', $row['title'], $match)) {
                $number = $match[4] ?? $match[1];
                $unit = $match[5] ?? $match[2];
                $stage = $match[3];
            }
            $stages[$row['stage']]['label'] = $stages[$row['stage']]['label'] ?? $stage;
            $stages[$row['stage']]['courses'][] = [
                'title' => $row['title'], 'number' => $number, 'unit' => $unit,
                'count' => $row['count'], 'url' => $row['url'],
            ];
        }

        return array_values($stages);
    }

    /**
     * The themes with resources (dcterms:relation, OERManager ADR-0004), by name.
     *
     * @return array<array{label: string, count: int, url: string}>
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
