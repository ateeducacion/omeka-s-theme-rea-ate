<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * The same search in singular or in plural, when it finds something: the full-text index
 * matches whole words, so «volcanes» misses the resources that say «volcán».
 *
 * The rules are the regular ones of Spanish. A wrong guess costs one count and is not
 * shown, because it finds nothing.
 *
 * Usage:
 *   foreach ($this->plugin('WordForms')($text, $siteId) as $text => $total) …
 */
class WordForms extends AbstractHelper
{
    /** Longer searches are sentences: changing one word of them helps little. */
    private const MAX_WORDS = 3;

    /**
     * @return array<string, int> Number of resources by search text.
     */
    public function __invoke(string $text, int $siteId): array
    {
        $found = [];
        foreach (self::variants($text) as $variant) {
            $total = (int) $this->getView()->api()->search('items', [
                'fulltext_search' => $variant,
                'site_id' => $siteId,
                'limit' => 0,
            ])->getTotalResults();
            if ($total > 0) {
                $found[$variant] = $total;
            }
        }

        return $found;
    }

    /**
     * All the words changed at once: «volcanes activos» gives «volcán activo».
     *
     * @return string[]
     */
    public static function variants(string $text): array
    {
        $text = mb_strtolower(trim($text));
        // Quotes and operators mean that the person knows exactly what to look for.
        if ($text === '' || !preg_match('/^[\p{L}\s]+$/u', $text)) {
            return [];
        }
        $words = preg_split('/\s+/u', $text);
        if (count($words) > self::MAX_WORDS) {
            return [];
        }

        $variants = [];
        foreach (['singular', 'singularInE', 'plural'] as $form) {
            $variant = implode(' ', array_map([self::class, $form], $words));
            if ($variant !== implode(' ', $words)) {
                $variants[] = $variant;
            }
        }

        return array_values(array_unique($variants));
    }

    private static function singular(string $word): string
    {
        if (mb_strlen($word) < 4) {
            return $word;
        }
        if (preg_match('/[^aeiouáéíóú][lrdjns]es$/u', $word)) {
            // nombres, calles, verdes: no singular ends in two consonants.
            return mb_substr($word, 0, -1);
        }
        if (preg_match('/^(.+)([aeiou])(n|s)es$/u', $word, $m)) {
            // volcanes: volcán. Words such as «imágenes» already carry their accent.
            $accent = ['a' => 'á', 'e' => 'é', 'i' => 'í', 'o' => 'ó', 'u' => 'ú'];
            return $m[1] . (preg_match('/[áéíóú]/u', $m[1]) ? $m[2] : $accent[$m[2]]) . $m[3];
        }
        if (preg_match('/^(.+)ces$/u', $word, $m)) {
            return $m[1] . 'z';
        }
        if (preg_match('/^(.+[lrdj])es$/u', $word, $m)) {
            return $m[1];
        }

        return preg_match('/^(.+[aeiouáéó])s$/u', $word, $m) ? $m[1] : $word;
    }

    /** «-es» is also the plural of a word in «-e»: clases, paisajes, enlaces. */
    private static function singularInE(string $word): string
    {
        return mb_strlen($word) > 3 && str_ends_with($word, 'es')
            ? mb_substr($word, 0, -1)
            : self::singular($word);
    }

    private static function plural(string $word): string
    {
        if (mb_strlen($word) < 4) {
            return $word;
        }
        if (preg_match('/^(.+)([áéíóú])(n|s)$/u', $word, $m)) {
            $plain = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u'];
            return $m[1] . $plain[$m[2]] . $m[3] . 'es';
        }
        if (preg_match('/^(.+)z$/u', $word, $m)) {
            return $m[1] . 'ces';
        }
        if (preg_match('/[aeiouáéó]$/u', $word)) {
            return $word . 's';
        }

        return preg_match('/[lrdjn]$/u', $word) ? $word . 'es' : $word;
    }
}
