<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Address of «Avisar de un problema» for a resource, from the theme setting
 * `report_problem_target`: an e-mail address, which gets the title and the address of
 * the resource already written, or the page of a form.
 *
 * Null when the setting is empty or is neither: the link is not shown.
 */
class ReportProblem extends AbstractHelper
{
    public function __invoke(string $title, string $url): ?string
    {
        $target = trim((string) $this->getView()->plugin('themeSetting')('report_problem_target'));
        if (filter_var($target, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:' . $target . '?' . http_build_query([
                'subject' => sprintf($this->getView()->plugin('translate')('Problema en el recurso: %s'), $title),
                'body' => $url . "\r\n\r\n",
            ], '', '&', PHP_QUERY_RFC3986);
        }

        return $this->getView()->plugin('SafeUrl')($target, ['https', 'http']);
    }
}
