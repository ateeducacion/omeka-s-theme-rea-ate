<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Plain-text label of a value, whatever its kind: the title of a linked resource,
 * the label of a URI (its address when it has none), or the literal text.
 *
 * A string cast is not enough: a linked value casts to its resource URL and a URI
 * without a label to nothing. The result is not escaped.
 *
 * Usage:
 *   $valueLabel = $this->plugin('ValueLabel');
 *   echo $escape($valueLabel($item->value('schema:about'), $valueLang));
 *   $topic = $valueLabel->first($item, ['schema:about', 'dcterms:subject']);
 */
class ValueLabel extends AbstractHelper
{
    /**
     * @param \Omeka\Api\Representation\ValueRepresentation|null $value
     * @param array|string|null $lang Languages for the title of a linked resource.
     */
    public function __invoke($value, $lang = null): string
    {
        if (!$value) {
            return '';
        }
        $linked = $value->valueResource();
        if ($linked) {
            return (string) $linked->displayTitle(null, $lang);
        }
        $uri = (string) $value->uri();
        if ($uri !== '') {
            return trim((string) $value->value()) ?: $uri;
        }

        return (string) $value;
    }

    /**
     * First value the resource has among several terms, in order of preference.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param string[] $terms
     * @return \Omeka\Api\Representation\ValueRepresentation|null
     */
    public function first($resource, array $terms)
    {
        foreach ($terms as $term) {
            $value = $resource->value($term);
            if ($value) {
                return $value;
            }
        }

        return null;
    }
}
