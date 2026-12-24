<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Content of the sidebar block of the item page
 * (view/common/resource-page-block-layout/block.phtml): the properties that the theme
 * setting «Propiedades del bloque lateral» lists, with the curriculum ones grouped by
 * subject when the resource fits the curriculum model.
 */
class CurriculumBlock extends AbstractHelper
{
    /** The same list as config/theme.ini, for a site that never saved the setting. */
    private const DEFAULT_PROPERTIES = "lrmi:educationalLevel\nschema:about\nlrmi:assesses\nlrmi:teaches";

    /**
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return array{themes: array, rows: array, alignedLabels: array, properties: array, lang: ?string}
     *         themes: values of dcterms:relation, whatever the setting lists;
     *         rows: rows of CurriculumAnchor::alignment(), empty without grouping;
     *         alignedLabels: [term => untranslated label] of the terms in the rows;
     *         properties: [term => ['label', 'values']] to list one by one;
     *         lang: language to print the values in, null for any.
     */
    public function __invoke($resource): array
    {
        $lang = $this->filterLang();
        $properties = $this->properties($resource, $lang);
        [$rows, $alignedLabels, $properties] = $this->group($resource, $properties);

        return [
            'themes' => $this->inLang($resource->value('dcterms:relation', ['all' => true]) ?: [], $lang),
            'rows' => $rows,
            'alignedLabels' => $alignedLabels,
            'properties' => $properties,
            'lang' => $lang,
        ];
    }

    /** Listed properties the resource has, in the order of the setting. */
    private function properties($resource, ?string $lang): array
    {
        $view = $this->getView();
        // themeSetting() returns null until the theme form is saved (theme.ini only fills
        // the form). A saved empty value still turns the block off.
        $setting = $view->themeSetting('anclaje_properties') ?? self::DEFAULT_PROPERTIES;
        $terms = $view->plugin('CurriculumTerms');

        $all = $resource->values();
        $properties = [];
        foreach ($view->plugin('SettingLines')((string) $setting) as $term) {
            $values = $this->inLang($all[$term]['values'] ?? [], $lang);
            if ($values) {
                $properties[$term] = [
                    'label' => $terms->label($term) ?? $view->translate($all[$term]['property']->label()),
                    'values' => $values,
                ];
            }
        }

        return $properties;
    }

    /**
     * Takes out of the list the subject, the level and the terms linked to items
     * (saberes, criterios), which go in the cards by subject. Terms with literals only
     * (duration, role…) stay in the list. Nothing changes if the block lacks subject or
     * level, or the resource does not fit the model.
     *
     * @return array{0: array, 1: array, 2: array} Rows, aligned labels, remaining list.
     */
    private function group($resource, array $properties): array
    {
        $anchor = $this->getView()->plugin('CurriculumAnchor');
        [$subjectTerm, $levelTerm] = $anchor->anchorTerms();
        if (!isset($properties[$subjectTerm], $properties[$levelTerm])) {
            return [[], [], $properties];
        }

        $anchorTerms = [$subjectTerm => true, $levelTerm => true];
        $alignedLabels = [];
        foreach (array_diff_key($properties, $anchorTerms) as $term => $property) {
            foreach ($property['values'] as $value) {
                // Linked by its resource, whatever the data type ("resource:item",
                // "customvocab:N" item vocabularies…), as CurriculumAnchor reads it.
                if ($value->valueResource()) {
                    $alignedLabels[$term] = $property['label'];
                    break;
                }
            }
        }

        $rows = $anchor->alignment($resource, array_keys($alignedLabels));

        return $rows
            ? [$rows, $alignedLabels, array_diff_key($properties, $alignedLabels, $anchorTerms)]
            : [[], [], $properties];
    }

    /** Language of the site when it filters values by locale, as resource-values.phtml does. */
    private function filterLang(): ?string
    {
        $view = $this->getView();
        if (!$view->status()->isSiteRequest() || !$view->siteSetting('filter_locale_values')) {
            return null;
        }

        return $view->lang() ?: null;
    }

    /** Values in the language, or without one. */
    private function inLang(array $values, ?string $lang): array
    {
        if ($lang === null) {
            return $values;
        }

        return array_values(array_filter($values, static function ($value) use ($lang): bool {
            $valueLang = (string) $value->lang();
            return $valueLang === '' || strcasecmp($valueLang, $lang) === 0;
        }));
    }
}
