<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Curriculum of the search result cards (view/search/results.phtml): what each card
 * shows of its courses, subjects, saberes and criterios.
 *
 * Two switches decide it. The search configuration: without the subject property in
 * its list, the cards show no anchoring and every property renders as the module does.
 * The theme setting «Anclaje curricular en los resultados»: without it, the cards keep
 * their courses only.
 *
 * Usage:
 *   $curriculum = $this->plugin('ResultCardCurriculum')->prepare($resources, $properties);
 *   $card = $curriculum->card($resource);
 */
class ResultCardCurriculum extends AbstractHelper
{
    /** @var CurriculumAnchor|null Null when the cards show no anchoring. */
    private $anchor;
    /** @var bool */
    private $showsAlignment = true;
    /** @var string[] */
    private $alignedTerms = [];

    /**
     * Reads the settings and loads in a few batches what the whole page needs, instead
     * of querying card by card (.project/docs/theme-overview.md, 6.4).
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation[] $resources
     * @param string[] $properties Properties the search configuration lists, in order.
     */
    public function prepare(array $resources, array $properties): self
    {
        $view = $this->getView();
        $anchor = $view->plugin('CurriculumAnchor');
        $terms = $view->plugin('CurriculumTerms');

        $this->showsAlignment = $anchor->showsInResults();
        $this->alignedTerms = $this->showsAlignment
            ? array_values(array_filter($properties, [$terms, 'isAligned']))
            : [];
        $this->anchor = in_array($anchor->anchorTerms()[0], $properties, true) ? $anchor : null;

        if ($this->anchor) {
            $this->anchor->primeResources($resources);
            if ($this->alignedTerms) {
                $this->anchor->primeAligned($resources, $this->alignedTerms);
            }
        }

        return $this;
    }

    /** Whether the cards show the folded «Anclaje curricular». */
    public function showsAlignment(): bool
    {
        return $this->showsAlignment;
    }

    /**
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return array{rows: array, courses: array, terms: string[]}
     *         rows: subjects with their courses, saberes and criterios, empty when the
     *         resource does not fit the curriculum model;
     *         courses: every course once, in stage order;
     *         terms: properties already shown by the two above.
     */
    public function card($resource): array
    {
        $rows = null;
        if ($this->anchor) {
            $rows = $this->alignedTerms
                ? $this->anchor->alignment($resource, $this->alignedTerms)
                : ($this->anchor)($resource);
        }
        if (!$rows) {
            return ['rows' => [], 'courses' => [], 'terms' => []];
        }

        return [
            'rows' => $rows,
            'courses' => $this->anchor::courses($rows),
            'terms' => $this->anchor->anchorTerms(),
        ];
    }
}
