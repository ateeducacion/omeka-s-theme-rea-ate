<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * The day a resource was added to the catalogue, as a <time> element: «hace 301 días»
 * asks the reader to do the sum.
 *
 * Usage: echo $this->plugin('AddedDate')($item, 'resource-days-ago');
 */
class AddedDate extends AbstractHelper
{
    /**
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param string $class CSS class; escaped here.
     * @return string HTML, empty when there is no date.
     */
    public function __invoke($resource, string $class): string
    {
        $date = $resource->created();
        if (!$date instanceof \DateTime) {
            return '';
        }
        $view = $this->getView();

        return sprintf(
            '<time class="%s" datetime="%s">%s</time>',
            $view->plugin('escapeHtmlAttr')($class),
            $date->format('Y-m-d'),
            $view->plugin('escapeHtml')(
                // Figures and not the name of the month: PHP writes it in English when the server
                // lacks the ICU data of the language, as in the Alpine images.
                sprintf($view->plugin('translate')('Added on %s'), $date->format('d/m/Y'))
            )
        );
    }
}
