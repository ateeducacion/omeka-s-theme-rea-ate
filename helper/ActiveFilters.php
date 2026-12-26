<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * The search in force in words, one entry per value, each with the address of the same
 * search without it: «Nivel: 3º ESO ✕» instead of «Educational Level es recurso con ID
 * 46277».
 *
 * It knows what the theme's own forms and links write: text, collection, class, and the
 * property and filter rows that look for a value. Anything else stays in `rest`, for
 * Omeka's own searchFilters().
 *
 * Usage:
 *   $active = $this->plugin('ActiveFilters')($query, $path);
 *   echo $this->partial('common/active-filters', $active);
 */
class ActiveFilters extends AbstractHelper
{
    /** Names visitors read elsewhere in the theme; other properties use their own label. */
    private const LABELS = [
        'lrmi:educationalLevel' => 'Nivel educativo', // @translate
        'lrmi:educationalAlignment' => 'Materia', // @translate
        'schema:about' => 'Materia', // @translate
        'lrmi:learningResourceType' => 'Tipo de recurso', // @translate
        'lrmi:educationalRole' => 'Audiencia destinataria', // @translate
        'dcterms:relation' => 'Temática', // @translate
        'lrmi:timeRequired' => 'Duración', // @translate
    ];

    /** Row types that look for a value; the rest (without value, excluded…) need words of their own. */
    private const VALUE_TYPES = ['eq', 'in', 'list', 'res', 'sw', 'ew', 'ma'];

    /** Not filters: how the results are shown, or fields the form sends for itself. */
    private const NOT_FILTERS = [
        'per_page', 'limit', 'offset', 'sort', 'sort_by', 'sort_order', 'view', 'submit', 'csrf',
        // AdvancedSearch shows these two beside the results.
        'facet', 'refine',
    ];

    /** @var array<string, array{term: string, label: string}|null> */
    private array $properties = [];

    /**
     * @param array  $query Query of the request.
     * @param string $path  Path of the page, without the query.
     * @return array{filters: array<int, array<string, string>>, rest: array, clearUrl: string}
     */
    public function __invoke(array $query, string $path): array
    {
        $param = $this->getView()->plugin('QueryParam');
        $translate = $this->getView()->plugin('translate');
        // Empty fields of the form would only lengthen the addresses.
        $query = array_filter(
            array_diff_key($query, ['page' => true, 'sort_by_default' => true, 'sort_order_default' => true]),
            static fn ($value): bool => $value !== '' && $value !== null
        );
        $rest = array_diff_key($query, array_flip(self::NOT_FILTERS));
        $found = [];

        foreach (['fulltext_search', 'search', 'q'] as $key) {
            $text = trim($param->text($query, $key));
            if ($text !== '') {
                $found[] = [$translate('Texto'), $text, array_diff_key($query, [$key => true])];
            }
            unset($rest[$key]);
        }

        [$found, $rest] = $this->duration($query, $rest, $found);
        foreach (['property' => ['property', 'text'], 'filter' => ['field', 'val']] as $name => [$field, $values]) {
            foreach (is_array($rest[$name] ?? null) ? $rest[$name] : [] as $index => $row) {
                $entries = $this->row($query, $name, $index, $row, $field, $values);
                if ($entries !== null) {
                    $found = array_merge($found, $entries);
                    unset($rest[$name][$index]);
                }
            }
            if (empty($rest[$name])) {
                unset($rest[$name]);
            }
        }

        foreach ([
            'item_set_id' => ['item_sets', $translate('Colección')],
            'resource_class_id' => ['resource_classes', $translate('Clase')],
        ] as $key => [$resource, $label]) {
            foreach ($param->items($query, $key) as $id) {
                $entity = ctype_digit($id) ? $this->read($resource, (int) $id) : null;
                if ($entity && $key === 'resource_class_id' && $entity->term() === 'lrmi:LearningResource') {
                    // The advanced search always sends it: every resource has it.
                    continue;
                }
                $name = !$entity ? $id
                    : ($key === 'item_set_id' ? $entity->displayTitle() : $translate($entity->label()));
                $found[] = [$label, (string) $name, $this->without($query, [$key], $id)];
            }
            unset($rest[$key]);
        }

        $keep = array_intersect_key($query, array_flip(['view', 'sort', 'sort_by', 'sort_order']));

        return [
            'filters' => array_map(static fn (array $entry): array => [
                'label' => $entry[0],
                'value' => $entry[1],
                'url' => self::url($path, $entry[2]),
            ], $found),
            'rest' => $rest,
            'clearUrl' => self::url($path, $keep),
        ];
    }

    /** The form turns «from 20 to 60 minutes» into a list of values: say the range. */
    private function duration(array $query, array $rest, array $found): array
    {
        $param = $this->getView()->plugin('QueryParam');
        $translate = $this->getView()->plugin('translate');
        $min = trim($param->text($query, 'dur_min'));
        $max = trim($param->text($query, 'dur_max'));
        unset($rest['dur_min'], $rest['dur_max']);
        if ($min === '' && $max === '') {
            return [$found, $rest];
        }

        $without = array_diff_key($query, ['dur_min' => true, 'dur_max' => true]);
        foreach (['property' => 'property', 'filter' => 'field'] as $name => $field) {
            foreach (is_array($rest[$name] ?? null) ? $rest[$name] : [] as $index => $row) {
                $property = is_array($row) ? $this->property($row[$field] ?? null) : null;
                if ($property && $property['term'] === 'lrmi:timeRequired') {
                    unset($rest[$name][$index], $without[$name][$index]);
                }
            }
        }
        $value = $min === '' ? sprintf($translate('hasta %s min'), $max)
            : ($max === '' ? sprintf($translate('desde %s min'), $min)
            : sprintf($translate('de %1$s a %2$s min'), $min, $max));
        $found[] = [$translate('Duración'), $value, $without];

        return [$found, $rest];
    }

    /**
     * @param mixed $row
     * @return array|null Null when the row is left to Omeka.
     */
    private function row(array $query, string $name, $index, $row, string $field, string $values): ?array
    {
        if (!is_array($row)) {
            return [];
        }
        if (in_array('not', [$row['joiner'] ?? null, $row['join'] ?? null], true)) {
            return null;
        }
        $type = $row['type'] ?? 'eq';
        $property = $this->property($row[$field] ?? null);
        if (!$property || !is_string($type) || !in_array($type, self::VALUE_TYPES, true)) {
            return null;
        }

        $entries = [];
        $items = $this->getView()->plugin('QueryParam')->items($row, $values);
        if ($property['term'] === 'lrmi:timeRequired' && count($items) > 1) {
            // A range that arrived without its ends: «de 20 a 60 min» rather than every value in it.
            unset($query[$name][$index]);
            $range = sprintf($this->getView()->plugin('translate')('de %1$s a %2$s min'), min($items), max($items));
            return [[$property['label'], $range, $query]];
        }
        foreach ($items as $value) {
            $shown = $value;
            if ($property['term'] === 'lrmi:timeRequired' && $value === '__no_match__') {
                // What the advanced form sends when no resource lasts that long.
                $shown = $this->getView()->plugin('translate')('ningún recurso en ese intervalo');
            }
            if ($type === 'res') {
                $item = ctype_digit($value) ? $this->read('items', (int) $value) : null;
                $shown = $item ? (string) $item->displayTitle() : $value;
            }
            $entries[] = [$property['label'], $shown, $this->without($query, [$name, $index, $values], $value)];
        }

        return $entries;
    }

    /**
     * The query without one value of a list; without the whole row when it was the last one.
     *
     * @param array<int, int|string> $path
     */
    private function without(array $query, array $path, string $value): array
    {
        $param = $this->getView()->plugin('QueryParam');
        $owner = count($path) === 1 ? $query : $query[$path[0]][$path[1]];
        $key = end($path);
        $left = array_values(array_diff($param->items($owner, (string) $key), [$value]));

        if (count($path) === 1) {
            if ($left) {
                $query[$key] = $left;
            } else {
                unset($query[$key]);
            }
        } elseif ($left) {
            $query[$path[0]][$path[1]][$key] = $left;
        } else {
            unset($query[$path[0]][$path[1]]);
        }

        return $query;
    }

    /**
     * @param mixed $field Id or term.
     * @return array{term: string, label: string}|null
     */
    private function property($field): ?array
    {
        if (!is_scalar($field) || (string) $field === '') {
            return null;
        }
        $field = (string) $field;
        if (!array_key_exists($field, $this->properties)) {
            $property = ctype_digit($field)
                ? $this->read('properties', (int) $field)
                : $this->getView()->api()->searchOne('properties', ['term' => $field])->getContent();
            $term = $property ? (string) $property->term() : '';
            $this->properties[$field] = $property ? [
                'term' => $term,
                'label' => (string) $this->getView()->plugin('translate')(self::LABELS[$term] ?? $property->label()),
            ] : null;
        }

        return $this->properties[$field];
    }

    /** @return object|null Null when it does not exist or the visitor may not see it. */
    private function read(string $resource, int $id): ?object
    {
        try {
            return $this->getView()->api()->read($resource, $id)->getContent();
        } catch (\Exception $e) {
            return null;
        }
    }

    private static function url(string $path, array $query): string
    {
        $string = http_build_query($query);

        return $string === '' ? $path : $path . '?' . $string;
    }
}
