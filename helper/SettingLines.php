<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Lines of a multi-line theme setting (one property or facet per line), without the
 * empty ones and the comments that start with #.
 */
class SettingLines extends AbstractHelper
{
    /** @return string[] */
    public function __invoke(?string $raw): array
    {
        // Up to 0.13.x theme.ini wrote a default as "a\nb" in one INI line; INI does not
        // expand "\n", so a site that saved that default stores a literal backslash-n.
        // Split on it as well (no property term contains a backslash).
        $lines = array_map('trim', preg_split('/\r\n|\r|\n|\\\\n/', (string) $raw));

        return array_values(array_filter(
            $lines,
            static fn (string $line): bool => $line !== '' && $line[0] !== '#'
        ));
    }
}
