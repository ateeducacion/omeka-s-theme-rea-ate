<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Other resources of the site for whoever is reading this one: first those of the same
 * subject and course, then those of the same subject, then those of the same theme.
 *
 * Usage: $related = $this->plugin('RelatedResources')($item, $siteId);
 */
class RelatedResources extends AbstractHelper
{
    public const LIMIT = 4;

    /**
     * @param \Omeka\Api\Representation\ItemRepresentation $item
     * @return \Omeka\Api\Representation\ItemRepresentation[]
     */
    public function __invoke($item, int $siteId): array
    {
        $subjects = $this->linked($item, 'lrmi:educationalAlignment');
        $courses = $this->linked($item, 'lrmi:educationalLevel');
        $themes = $this->linked($item, 'dcterms:relation');

        // Only AdvancedSearch takes a list of values in a row; Omeka alone fails with it, so
        // it gets the first one.
        $takesLists = $this->getView()->getHelperPluginManager()->has('getSearchConfig');

        $related = [];
        foreach ([
            $subjects && $courses
                ? ['lrmi:educationalAlignment' => $subjects, 'lrmi:educationalLevel' => $courses]
                : [],
            $subjects ? ['lrmi:educationalAlignment' => $subjects] : [],
            $themes ? ['dcterms:relation' => $themes] : [],
        ] as $terms) {
            if (!$terms || count($related) >= self::LIMIT) {
                continue;
            }
            $rows = [];
            foreach ($terms as $term => $ids) {
                $rows[] = [
                    'joiner' => 'and',
                    'property' => $term,
                    'type' => 'res',
                    'text' => $takesLists ? $ids : (string) $ids[0],
                ];
            }
            $items = $this->getView()->api()->search('items', [
                'site_id' => $siteId,
                'property' => $rows,
                // This resource and the ones already found come back too.
                'limit' => self::LIMIT + count($related) + 1,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ])->getContent();
            foreach ($items as $other) {
                if ($other->id() !== $item->id() && count($related) < self::LIMIT) {
                    $related[$other->id()] = $other;
                }
            }
        }

        return array_values($related);
    }

    /** @return int[] */
    private function linked($item, string $term): array
    {
        $ids = [];
        foreach ($item->value($term, ['all' => true]) ?: [] as $value) {
            $linked = $value->valueResource();
            if ($linked) {
                $ids[] = $linked->id();
            }
        }

        return array_values(array_unique($ids));
    }
}
