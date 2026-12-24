<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Prepares the thematic axes of a resource (dcterms:relation, OERManager ADR-0004)
 * for the «Temática» row of the item page and of the result card.
 *
 * Each linked axis gets the search of its resources (the same one the
 * AdvancedSearch metadata-search-link builds), its item page and its definition.
 * A literal or a URI has a label only. Nothing is escaped here.
 */
class ThematicAxes extends AbstractHelper
{
    public const TERM = 'dcterms:relation';

    /**
     * @param \Omeka\Api\Representation\ValueRepresentation[] $values
     * @return array [['label' => string, 'url' => ?string, 'itemUrl' => ?string, 'description' => string], ...]
     */
    public function __invoke(array $values): array
    {
        // Through the view: Omeka loads the file of a theme helper only when asked for it.
        $valueLabel = $this->getView()->plugin('ValueLabel');
        $axes = [];
        foreach ($values as $value) {
            $linked = $value->valueResource();
            if ($linked) {
                // Definition first, as for the curriculum codes, then the description.
                $description = $linked->value('skos:definition') ?: $linked->value('dcterms:description');
                $axes[] = [
                    'label'       => (string) $linked->displayTitle(),
                    'url'         => $this->searchUrl((string) $linked->id()),
                    'itemUrl'     => $linked->siteUrl(),
                    'description' => $description ? trim(strip_tags((string) $description)) : '',
                ];
                continue;
            }
            $label = trim($valueLabel($value));
            if ($label !== '') {
                $axes[] = ['label' => $label, 'url' => null, 'itemUrl' => null, 'description' => ''];
            }
        }

        return $axes;
    }

    private function searchUrl(string $id): string
    {
        return $this->getView()->url(
            'site/resource',
            ['controller' => 'item', 'action' => 'browse'],
            ['query' => ['property' => [['property' => self::TERM, 'type' => 'res', 'text' => $id]]]],
            true
        );
    }
}
