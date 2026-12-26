<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * The one page that lists the resources, when the site names it in the theme settings:
 * an AdvancedSearch page with facets. Omeka's own list (/item) then leads to it, with
 * the same search said in the words of that page.
 *
 * Without the setting, or when it names nothing that exists in the site, everything
 * stays as Omeka has it.
 *
 * Usage:
 *   $catalogue = $this->plugin('Catalogue')();
 *   $catalogue->url(['fulltext_search' => 'volcán']);
 */
class Catalogue extends AbstractHelper
{
    /** Row types that both searches understand in the same way. */
    private const TYPES = [
        'eq', 'neq', 'in', 'nin', 'res', 'nres', 'sw', 'nsw', 'ew', 'new', 'list', 'nlist', 'ex', 'nex',
    ];

    /** Types that ask for no value; AdvancedSearch drops a row that has none. */
    private const TYPES_WITHOUT_VALUE = ['ex', 'nex'];

    /** How a list is shown, not what it looks for. */
    private const PRESENTATION = [
        'page', 'per_page', 'limit', 'offset', 'view', 'submit', 'csrf',
        'sort_by', 'sort_order', 'sort_by_default', 'sort_order_default',
        // The form also sends the duration as a row with the values in that range.
        'dur_min', 'dur_max',
    ];

    /** Parameters that the search page reads with the same name and meaning. */
    private const SHARED = ['item_set_id', 'resource_class_id', 'facet', 'sort'];

    /** @var string|null|false False until it is looked up. */
    private $path = false;

    public function __invoke(): self
    {
        return $this;
    }

    /** Path of the page; null when the site has not chosen one. */
    public function path(): ?string
    {
        if ($this->path === false) {
            $this->path = $this->find(trim((string) $this->getView()->themeSetting('catalogue_page'), " /\t"));
        }

        return $this->path;
    }

    /** Address of the resources that answer a query written for /item. */
    public function url(array $query = []): string
    {
        return $this->urlFor($query) ?? self::address(
            $this->getView()->url('site/resource', ['controller' => 'item', 'action' => 'browse'], true),
            $query
        );
    }

    /** The same search in the chosen page; null when there is none or it cannot say it. */
    public function urlFor(array $query): ?string
    {
        $path = $this->path();
        $translated = $path === null ? null : self::translate($query, fn (int $id): ?string => $this->term($id));

        return $translated === null ? null : self::address($path, $translated);
    }

    /** Sends the visitor on; the template that calls it must print nothing else. */
    public function redirect(string $url): void
    {
        $response = $this->getView()->currentSite()->getServiceLocator()
            ->get('Application')->getMvcEvent()->getResponse();
        $response->getHeaders()->addHeaderLine('Location', $url);
        $response->setStatusCode(302);
    }

    /**
     * Omeka's query in AdvancedSearch's words.
     *
     * @param callable(int): ?string $term Term of a property, from its id.
     * @return array|null Null when a filter has no equivalent: leaving it out would
     *                    show resources that the visitor did not ask for.
     */
    public static function translate(array $query, callable $term): ?array
    {
        if (isset($query['sort_by_default'])) {
            // Omeka wrote its own order; the search page has one.
            unset($query['sort_by'], $query['sort_order']);
        }
        $isEmpty = static fn ($value): bool => $value === '' || $value === null || $value === [];
        $query = array_filter($query, static fn ($value): bool => !$isEmpty($value));
        $result = [];

        $texts = array_intersect_key($query, ['q' => true, 'fulltext_search' => true, 'search' => true]);
        if ($texts) {
            if (array_filter($texts, 'is_array') || count(array_unique($texts)) > 1) {
                return null;
            }
            $result['q'] = (string) reset($texts);
        }

        $property = self::rows($query['property'] ?? [], ['property', 'text', 'joiner'], $term);
        $filter = self::rows($query['filter'] ?? [], ['field', 'val', 'join'], $term);
        if ($property === null || $filter === null) {
            return null;
        }
        $rows = array_merge($property, $filter);
        if ($property && $filter && in_array('or', array_column($rows, 'join'), true)) {
            // Omeka reads them as two groups; in a single one, «or» would reach the other's.
            return null;
        }

        $rest = array_diff_key($query, $texts, array_flip(self::PRESENTATION), [
            'property' => true, 'filter' => true,
        ]);
        if (array_diff_key($rest, array_flip(self::SHARED))) {
            return null;
        }
        $result += $rest;
        if ($rows) {
            $result['filter'] = $rows;
        }

        $sortBy = $query['sort_by'] ?? null;
        // AdvancedSearch cannot order by date; the ids grow with it.
        $sortBy = ['created' => 'id', 'title' => 'dcterms:title'][is_string($sortBy) ? $sortBy : ''] ?? $sortBy;
        if (is_string($sortBy) && !isset($result['sort'])) {
            // The page ignores an order that its configuration does not list.
            $result['sort'] = $sortBy . (($query['sort_order'] ?? null) === 'desc' ? ' desc' : ' asc');
        }

        return $result;
    }

    /**
     * Rows of `property` or `filter` as AdvancedSearch filters.
     *
     * @param mixed $sent
     * @param string[] $keys Names of the field, the value and the joiner in those rows.
     * @return array[]|null Null when a row cannot be said in the same way.
     */
    private static function rows($sent, array $keys, callable $term): ?array
    {
        [$fieldKey, $valueKey, $joinKey] = $keys;
        $isEmpty = static fn ($value): bool => $value === '' || $value === null || $value === [];
        $rows = [];
        foreach ((array) $sent as $row) {
            if (!is_array($row)) {
                continue;
            }
            $type = $row['type'] ?? 'eq';
            $withoutValue = in_array($type, self::TYPES_WITHOUT_VALUE, true);
            $value = $row[$valueKey] ?? null;
            if (is_array($value)) {
                $value = array_values(array_filter($value, static fn ($text): bool => !$isEmpty($text)));
            }
            if (!$withoutValue && $isEmpty($value)) {
                // An untouched row of the form.
                continue;
            }
            $field = $row[$fieldKey] ?? null;
            if (!is_scalar($field)
                // «Any property»: AdvancedSearch would drop the row and show everything.
                || $isEmpty($field)
                || !in_array($type, self::TYPES, true)
                || array_diff_key($row, array_flip([$fieldKey, $valueKey, $joinKey, 'type']))
            ) {
                return null;
            }
            // The theme's form sends the id of the property; the search page fails with it.
            $field = ctype_digit((string) $field) ? $term((int) $field) : (string) $field;
            if ($field === null) {
                return null;
            }
            $join = $row[$joinKey] ?? null;
            if (!$rows && $join === 'not') {
                // It ignores the joiner of the first row, and would show what is left out.
                return null;
            }
            $filter = ['field' => $field, 'type' => $type, 'val' => $withoutValue ? '1' : $value];
            if ($rows && in_array($join, ['or', 'not'], true)) {
                $filter['join'] = $join;
            }
            $rows[] = $filter;
        }

        return $rows;
    }

    private function term(int $id): ?string
    {
        try {
            return (string) $this->getView()->api()->read('properties', $id)->getContent()->term();
        } catch (\Exception $e) {
            return null;
        }
    }

    /** @param string $name Slug of a search page, or «page/slug» of a site page that has one. */
    private function find(string $name): ?string
    {
        if ($name === '') {
            return null;
        }
        $view = $this->getView();
        $site = $view->currentSite();
        if (!$site) {
            return null;
        }
        $base = rtrim((string) $site->siteUrl(), '/') . '/';

        try {
            if (str_starts_with($name, 'page/')) {
                $page = $view->api()->read('site_pages', [
                    'site' => $site->id(),
                    'slug' => substr($name, strlen('page/')),
                ])->getContent();
                foreach ($page->blocks() as $block) {
                    if ($block->layout() === 'searchingForm') {
                        return $base . $name;
                    }
                }
                return null;
            }

            $config = $view->api()->read('search_configs', ['slug' => $name])->getContent();
            $enabled = array_map('intval', (array) $view->siteSetting('advancedsearch_configs', []));

            return in_array((int) $config->id(), $enabled, true) ? $base . $name : null;
        } catch (\Exception $e) {
            // Without the module, or with a name that nobody has, Omeka's list is there.
            return null;
        }
    }

    private static function address(string $path, array $query): string
    {
        return $path . ($query ? '?' . http_build_query($query) : '');
    }
}
