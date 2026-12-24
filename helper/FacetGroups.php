<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Groups the values of a search facet by what they belong to: a course by its stage
 * (cur:Curso → cur:etapa), a schema:DefinedTerm by its schema:DefinedTermSet.
 *
 * The theme setting «Facetas agrupadas» lists the facets to group. Groups are read
 * from the catalogue by id, so nothing depends on translated labels.
 *
 * Usage (view/search/facets-list.phtml):
 *   $maps = $this->plugin('FacetGroups')->maps($facets);
 *   $parts = $this->plugin('FacetGroups')->partition($values, $maps['lrmi:educationalLevel']);
 */
class FacetGroups extends AbstractHelper
{
    public function __invoke(): self
    {
        return $this;
    }

    /**
     * Group of each value, for the facets that are configured to be grouped and have
     * some value with a group.
     *
     * @param array $facets [facet name => [['value' => string, ...], ...]]
     * @return array [facet name => [value => ['label' => string, 'order' => int, 'position' => ?int]]]
     */
    public function maps(array $facets): array
    {
        $view = $this->getView();
        $names = $view->plugin('SettingLines')($view->themeSetting('advancedsearch_grouped_facets'));
        if (!$names) {
            return [];
        }

        // A title that is in both models keeps its DefinedTermSet.
        $groups = $this->termSetGroups() + $this->stageGroups();
        $maps = [];
        foreach ($names as $name) {
            $values = array_filter(array_column($facets[$name] ?? [], 'value'), 'is_scalar');
            $map = array_intersect_key($groups, array_flip(array_map('strval', $values)));
            if ($map) {
                $maps[$name] = $map;
            }
        }

        return $maps;
    }

    /**
     * Splits the prepared values of a facet: its groups in order, and what has no group.
     *
     * Order: position of the group (schema:position, or the rank of the stage), the ones
     * without position last, and the id when they tie.
     *
     * @param array $values [['value' => string, 'active' => bool, ...], ...]
     * @param array $map One of the maps of maps().
     * @return array{groups: array<int, array{label: string, active: bool, values: array}>, ungrouped: array}
     */
    public function partition(array $values, array $map): array
    {
        $groups = [];
        $ungrouped = [];
        foreach ($values as $value) {
            $group = $map[$value['value']] ?? null;
            if (!$group) {
                $ungrouped[] = $value;
                continue;
            }
            $groups[$group['order']] ??= $group + ['active' => false, 'values' => []];
            $groups[$group['order']]['values'][] = $value;
            if (!empty($value['active'])) {
                $groups[$group['order']]['active'] = true;
            }
        }
        usort($groups, static fn (array $a, array $b): int
            => [$a['position'] ?? PHP_INT_MAX, $a['order']] <=> [$b['position'] ?? PHP_INT_MAX, $b['order']]);

        return ['groups' => $groups, 'ungrouped' => $ungrouped];
    }

    /**
     * Former model and other vocabularies: one query for the DefinedTermSets (a handful)
     * and one for the terms of each, by the id they link to.
     */
    private function termSetGroups(): array
    {
        $property = trim((string) $this->getView()->themeSetting('advancedsearch_termset_property'))
            ?: 'schema:inDefinedTermSet';

        $groups = [];
        foreach ($this->search(['resource_class_term' => 'schema:DefinedTermSet']) as $set) {
            $position = $set->value('schema:position');
            $group = [
                'label' => $set->displayTitle(),
                'order' => $set->id(),
                'position' => $position !== null ? (int) $position->value() : null,
            ];
            $terms = $this->search([
                'resource_class_term' => 'schema:DefinedTerm',
                'property' => [['property' => $property, 'type' => 'res', 'text' => (string) $set->id()]],
            ]);
            foreach ($terms as $term) {
                $groups[$term->displayTitle()] = $group;
            }
        }

        return $groups;
    }

    /**
     * cur: curriculum model: two queries, the stages (about 4) and the courses with a
     * stage (about 18). Without the cur vocabulary the class does not exist and the
     * search returns nothing.
     */
    private function stageGroups(): array
    {
        $anchor = $this->getView()->plugin('CurriculumAnchor');

        $stages = [];
        foreach ($this->search(['resource_class_term' => 'cur:Etapa']) as $stage) {
            $notation = $stage->value('skos:notation');
            $position = $stage->value('schema:position');
            $stages[$stage->id()] = [
                'label' => $stage->displayTitle(),
                'order' => $stage->id(),
                'position' => $anchor::stageRank(
                    $notation !== null ? (string) $notation : null,
                    $position !== null ? (string) $position : null,
                    $anchor->stageOrder()
                ),
            ];
        }
        if (!$stages) {
            return [];
        }

        $groups = [];
        $courses = $this->search([
            'resource_class_term' => 'cur:Curso',
            'property' => [['property' => $anchor::CUR_STAGE, 'type' => 'ex']],
        ]);
        foreach ($courses as $course) {
            foreach ($course->value($anchor::CUR_STAGE, ['all' => true]) ?: [] as $value) {
                $stage = $value->valueResource();
                if ($stage && isset($stages[$stage->id()])) {
                    $groups[$course->displayTitle()] ??= $stages[$stage->id()];
                    break;
                }
            }
        }

        return $groups;
    }

    /** @return \Omeka\Api\Representation\ItemRepresentation[] Empty when the search fails. */
    private function search(array $query): array
    {
        try {
            return $this->getView()->api()->search('items', $query)->getContent();
        } catch (\Exception $e) {
            return [];
        }
    }
}
