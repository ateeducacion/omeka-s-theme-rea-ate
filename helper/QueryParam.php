<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Reads parameters of the request query in the shape a template expects.
 *
 * Any visitor can send "?search[]=x" where a string is expected, or
 * "?item_set_id=5" where a list is. Passing those straight to trim(), array_map()
 * or escapeHtml() throws, so a public URL answers with a 500 error. These methods
 * never throw: a value of the wrong shape becomes the nearest valid one, or empty.
 *
 * They only fix the shape. The output still needs the escaping of its context.
 *
 * Usage:
 *   $queryParam = $this->plugin('QueryParam');
 *   $search = $queryParam->text($query, 'search');
 *   foreach ($queryParam->items($query, 'item_set_id') as $id) …
 */
class QueryParam extends AbstractHelper
{
    public function __invoke(): self
    {
        return $this;
    }

    /** A parameter that must be a single text; a list or a missing key gives $default. */
    public function text(?array $query, string $key, string $default = ''): string
    {
        $value = $query[$key] ?? null;

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * A parameter that may be one value or a list of them. Empty and nested values
     * are dropped.
     *
     * @return string[]
     */
    public function items(?array $query, string $key): array
    {
        $items = [];
        foreach ((array) ($query[$key] ?? []) as $value) {
            if (is_scalar($value) && (string) $value !== '') {
                $items[] = (string) $value;
            }
        }

        return $items;
    }

    /**
     * A parameter that must be a list of rows, such as property[0][text]. Rows that
     * are not arrays are dropped; their fields are left as sent.
     *
     * @return array[]
     */
    public function rows(?array $query, string $key): array
    {
        $rows = $query[$key] ?? null;

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /**
     * Like rows(), with every field reduced to one text: the first value of a list.
     *
     * @return array<int, array<string, string>>
     */
    public function flatRows(?array $query, string $key): array
    {
        return array_map(function (array $row): array {
            $flat = [];
            foreach (array_keys($row) as $field) {
                $flat[$field] = $this->items($row, (string) $field)[0] ?? '';
            }
            return $flat;
        }, $this->rows($query, $key));
    }
}
