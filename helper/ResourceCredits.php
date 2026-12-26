<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Who made a resource, who holds its rights, and the citation to paste when reusing it.
 *
 * The citation follows what Creative Commons asks for: title, author, source and
 * licence. A part that the resource does not record is left out.
 *
 * Usage:
 *   $credits = $this->plugin('ResourceCredits')($item, $valueLang);
 *   if ($credits): echo $this->partial('common/item-credits', ['credits' => $credits]); endif;
 */
class ResourceCredits extends AbstractHelper
{
    /**
     * @param \Omeka\Api\Representation\ItemRepresentation $item
     * @param array|null $lang Languages of the titles.
     * @return array{authors: string[], holders: string[], publishers: string[], citation: string}|null
     *   Null when the resource names nobody: there is nothing to credit.
     */
    public function __invoke($item, ?array $lang = null): ?array
    {
        $authors = $this->names($item, 'dcterms:creator', $lang);
        $holders = $this->names($item, 'dcterms:rightsHolder', $lang);
        $publishers = $this->names($item, 'dcterms:publisher', $lang);
        if (!$authors && !$holders && !$publishers) {
            return null;
        }

        return [
            'authors' => $authors,
            'holders' => $holders,
            'publishers' => $publishers,
            'citation' => $this->citation($item, $authors ?: $holders ?: $publishers, $lang),
        ];
    }

    /** @return string[] */
    private function names($item, string $term, ?array $lang): array
    {
        $label = $this->getView()->plugin('ValueLabel');
        $names = [];
        foreach ($item->value($term, ['all' => true]) ?: [] as $value) {
            $names[] = trim($label($value, $lang));
        }

        return array_values(array_unique(array_filter($names, static fn (string $name): bool => $name !== '')));
    }

    /** @param string[] $credited */
    private function citation($item, array $credited, ?array $lang): string
    {
        $translate = $this->getView()->plugin('translate');
        $parts = [sprintf('«%s»', $item->displayTitle(null, $lang)), implode(', ', $credited)];

        $license = $item->value('dcterms:license');
        if ($license && $license->uri()) {
            $badge = $this->getView()->plugin('LicenseBadge')($license->uri());
            $uri = $badge ? $badge['uri'] : (string) $license->uri();
            $name = $badge ? $badge['label'] : trim((string) $license->value());
            $parts[] = $name === ''
                ? sprintf($translate('Licence: %s'), $uri)
                : sprintf($translate('Licence: %1$s (%2$s)'), $name, $uri);
        }
        $parts[] = (string) $item->siteUrl(null, true);

        // The address goes last and without a full stop, which some programs would add to the link.
        return implode('. ', array_map(static fn (string $part): string => rtrim($part, '. '), $parts));
    }
}
