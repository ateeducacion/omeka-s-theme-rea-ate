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
        $anchor = $this->getView()->plugin('CurriculumAnchor');
        $lang = $this->filterLang();
        $properties = $this->properties($resource, $lang);
        [$rows, $alignedLabels, $properties] = $this->group($resource, $properties, $lang);

        return [
            'themes' => $anchor::inLang($resource->value('dcterms:relation', ['all' => true]) ?: [], $lang),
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
        $anchor = $view->plugin('CurriculumAnchor');

        $all = $resource->values();
        $properties = [];
        foreach ($view->plugin('SettingLines')((string) $setting) as $term) {
            $values = $anchor::inLang($all[$term]['values'] ?? [], $lang);
            if ($term === 'dcterms:rights') {
                $values = $this->withoutRepeatedLicense($resource, $values);
            }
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
     * Rights that only name again the Creative Commons licence of dcterms:license, which
     * the item page already shows with its badge. A different licence or any other text
     * stays, and so does everything when the resource has no licence with a badge.
     */
    private function withoutRepeatedLicense($resource, array $values): array
    {
        $license = $resource->value('dcterms:license');
        $badge = $license ? $this->getView()->plugin('LicenseBadge')($license->uri()) : null;
        if (!$badge) {
            return $values;
        }
        $shown = self::licenseConditions($badge['label']);

        return array_values(array_filter(
            $values,
            static fn ($value): bool => self::licenseConditions((string) $value) !== $shown
        ));
    }

    /** Conditions («by», «nc», «nd», «sa», «zero») a short licence name states, null if it is not one. */
    private static function licenseConditions(string $name): ?array
    {
        if (!preg_match('/^\s*(creative commons|cc[ -]?by|cc[ -]?0)\b[\w\s:.,()\/-]{0,80}$/iu', $name)) {
            return null;
        }
        $words = [
            'by' => '\bby\b|attribution|atribuci[oó]n|reconocimiento',
            'nc' => '\bnc\b|non-?\s?commercial|no\s?comercial',
            'nd' => '\bnd\b|no-?\s?deriv|sin\s?(obra\s?)?deriv',
            'sa' => '\bsa\b|share-?\s?alike|compartir\s?igual',
            'zero' => '\bcc[ -]?0\b|\bzero\b',
        ];

        return array_keys(array_filter($words, static fn (string $w): bool => (bool) preg_match("/$w/iu", $name)));
    }

    /**
     * Takes out of the list the subject, the level and the terms linked to items
     * (saberes, criterios), which go in the cards by subject. Terms with literals only
     * (duration, role…) stay in the list. Nothing changes if the block lacks subject or
     * level, or the resource does not fit the model.
     *
     * @return array{0: array, 1: array, 2: array} Rows, aligned labels, remaining list.
     */
    private function group($resource, array $properties, ?string $lang): array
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

        $rows = $anchor->alignment($resource, array_keys($alignedLabels), $lang);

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
}
